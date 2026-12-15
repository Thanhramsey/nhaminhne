<?php

namespace App\Http\Controllers;

use App\Finance\Book;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class FinancialLifecycleController
{
    public function __invoke(Request $r, string $scope = 'personal', ?int $space = null)
    {
        try {
            $response = DB::transaction(function () use ($r, $scope, $space) {
                $saving = str_starts_with($r->route()->getName(), 'savings.');
                $installment = str_starts_with($r->route()->getName(), 'installments.');
                $type = $installment ? 'installments' : ($saving ? 'savings' : 'debts');
                $book = Book::resolve(($saving || $installment) ? $scope : 'personal', ($saving || $installment) ? $space : auth()->id());
                abort_unless($book->enabled, 409);
                $book->manage();
                $table = $installment ? 'installment_contracts' : ($saving ? 'savings_goals' : 'private_debts');
                $entryTable = $installment ? 'installment_payments' : ($saving ? 'savings_entries' : 'debt_payments');
                $fk = $installment ? 'contract_id' : ($saving ? 'goal_id' : 'debt_id');
                $id = (int) $r->route('id');
                $row = $book->rows($table)->where('id', $id)->lockForUpdate()->first() ?? abort(404);
                $entries = $book->rows($entryTable)->where($fk, $id);
                if ($r->isMethodSafe()) {
                    $book->audit($type.'.export', $id);

                    return response()->json(['format' => 'nhaminh-financial-v1', 'type' => $installment ? 'installment' : ($saving ? 'savings' : 'debt'), 'exported_at' => now()->toIso8601String(), 'record' => $row, 'entries' => $entries->orderBy('id')->get(), 'periods' => $installment ? $book->rows('installment_periods')->where('contract_id', $id)->orderBy('sequence')->get() : []], 200, [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)->header('Content-Disposition', 'attachment; filename="'.($installment ? 'installment' : ($saving ? 'savings' : 'debt')).'-'.$id.'.json"');
                }
                $input = $r->validate(['version' => 'required|integer|min:1']);
                abort_if((int) $input['version'] !== $row->version, 409);
                if ($r->isMethod('delete')) {
                    $data = $r->validate(['confirmation' => 'required|string|max:100', 'password' => 'required|string|max:255']);
                    abort_unless(hash_equals(($saving || $installment) ? $row->name : $row->counterparty, $data['confirmation']), 422);
                    abort_unless(Hash::check($data['password'], auth()->user()->password), 422);
                    abort_unless($row->closed, 409, 'Đóng hồ sơ trước khi xóa lịch sử.');
                    $entries->delete();
                    if ($installment) {
                        $book->rows('installment_periods')->where('contract_id', $id)->delete();
                    }
                    $book->rows($table)->where('id', $id)->delete();
                } else {
                    $closed = (bool) $r->validate(['closed' => 'required|boolean'])['closed'];
                    if ($installment && $closed) {
                        abort_unless((int) (clone $entries)->whereNull('voided_at')->sum('amount') === (int) $row->total, 422, 'Chỉ đóng hợp đồng đã ghi đủ các kỳ.');
                    }
                    if (! $saving && ! $installment && $closed) {
                        $paid = (int) (clone $entries)->whereNull('voided_at')->sum('amount');
                        abort_unless($paid === (int) $row->principal, 422, 'Chỉ đóng khoản nợ đã trả đủ.');
                    }
                    $book->rows($table)->where('id', $id)->update(['closed' => $closed, 'version' => $row->version + 1, 'updated_at' => now()]);
                }
                $book->audit($type.'.'.($r->isMethod('delete') ? 'purge' : 'state'), $id);

                return response()->noContent();
            }, 3);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } catch (QueryException) {
            abort(503, 'Không xử lý được hồ sơ.');
        }
    }
}
