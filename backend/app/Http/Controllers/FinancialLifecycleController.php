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
                $book = Book::resolve($saving ? $scope : 'personal', $saving ? $space : auth()->id());
                abort_unless($book->enabled, 409);
                $book->manage();
                $table = $saving ? 'savings_goals' : 'private_debts';
                $entryTable = $saving ? 'savings_entries' : 'debt_payments';
                $fk = $saving ? 'goal_id' : 'debt_id';
                $id = (int) $r->route('id');
                $row = $book->rows($table)->where('id', $id)->lockForUpdate()->first() ?? abort(404);
                $entries = $book->rows($entryTable)->where($fk, $id);
                if ($r->isMethodSafe()) {
                    $book->audit($saving ? 'savings.export' : 'debts.export', $id);

                    return response()->json(['format' => 'nhaminh-financial-v1', 'type' => $saving ? 'savings' : 'debt', 'exported_at' => now()->toIso8601String(), 'record' => $row, 'entries' => $entries->orderBy('id')->get()], 200, [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)->header('Content-Disposition', 'attachment; filename="'.($saving ? 'savings' : 'debt').'-'.$id.'.json"');
                }
                $input = $r->validate(['version' => 'required|integer|min:1']);
                abort_if((int) $input['version'] !== $row->version, 409);
                if ($r->isMethod('delete')) {
                    $data = $r->validate(['confirmation' => 'required|string|max:100', 'password' => 'required|string|max:255']);
                    abort_unless(hash_equals($saving ? $row->name : $row->counterparty, $data['confirmation']), 422);
                    abort_unless(Hash::check($data['password'], auth()->user()->password), 422);
                    abort_unless($row->closed, 409, 'Đóng hồ sơ trước khi xóa lịch sử.');
                    $entries->delete();
                    $book->rows($table)->where('id', $id)->delete();
                } else {
                    $closed = (bool) $r->validate(['closed' => 'required|boolean'])['closed'];
                    if (! $saving && $closed) {
                        $paid = (int) (clone $entries)->whereNull('voided_at')->sum('amount');
                        abort_unless($paid === (int) $row->principal, 422, 'Chỉ đóng khoản nợ đã trả đủ.');
                    }
                    $book->rows($table)->where('id', $id)->update(['closed' => $closed, 'version' => $row->version + 1, 'updated_at' => now()]);
                }
                $book->audit(($saving ? 'savings.' : 'debts.').($r->isMethod('delete') ? 'purge' : 'state'), $id);

                return response()->noContent();
            }, 3);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } catch (QueryException) {
            abort(503,'Không xử lý được hồ sơ.');
        }
    }
}
