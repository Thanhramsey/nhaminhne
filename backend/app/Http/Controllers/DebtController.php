<?php

namespace App\Http\Controllers;

use App\Finance\Book;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class DebtController
{
    public function __invoke(Request $r)
    {
        try {
            $response = DB::transaction(function () use ($r) {
                $book = Book::resolve('personal', auth()->id());
                if (! $book->enabled) {
                    abort_unless($r->isMethodSafe(), 409, 'Sổ cá nhân đang tắt.');

                    return response()->json(['enabled' => false]);
                }
                $query = $book->rows('private_debts');
                $id = $r->route('id');
                $row = $id ? (clone $query)->where('id', $id)->lockForUpdate()->first() : null;
                if ($id) {
                    abort_unless($row, 404);
                }
                $payments = $book->rows('debt_payments')->where('debt_id', $id);
                $paid = fn () => (int) (clone $payments)->whereNull('voided_at')->sum('amount');
                $today = now('Asia/Ho_Chi_Minh')->toDateString();
                if ($r->isMethodSafe()) {
                    $input = $r->validate(['q' => 'nullable|string|max:100', 'page' => 'sometimes|integer|min:1|max:100000']);
                    if ($row) {
                        if (!empty($input['q'])) $payments->where('note', 'like', '%'.$input['q'].'%');
                        $page = $payments->orderByDesc('paid_on')->orderByDesc('id')->paginate(12);
                        foreach ($page as $item) {
                            $item->amount = (string) $item->amount;
                        }

                        return response()->json(['enabled' => true, 'items' => $page->items(), 'count' => $page->total(), 'last_page' => $page->lastPage(), 'version' => $row->version]);
                    }
                    if (! empty($input['q'])) {
                        $query->where('counterparty', 'like', '%'.$input['q'].'%');
                    }
                    $aggregate = $book->rows('debt_payments')->whereColumn('debt_id', 'private_debts.id');
                    $query->select('private_debts.*')->selectSub((clone $aggregate)->whereNull('voided_at')->selectRaw('COALESCE(SUM(amount),0)'), 'paid')->selectSub((clone $aggregate)->selectRaw('COUNT(*)'), 'payment_count');
                    $page = $query->orderByDesc('id')->paginate(24);
                    foreach ($page as $item) {
                        $item->payment_count = (int) $item->payment_count;
                        $item->principal = (string) $item->principal;
                        $item->paid = (string) $item->paid;
                        $item->remaining = (string) ((int) $item->principal - (int) $item->paid);
                        $item->overdue = $item->due_on && $item->due_on < $today && (int) $item->remaining > 0;
                    }

                    return response()->json(['enabled' => true, 'items' => $page->items(), 'count' => $page->total(), 'last_page' => $page->lastPage()]);
                }
                abort_if($row && $row->closed, 409, 'Khoản nợ đã đóng.');
                if ($row) {
                    $version = $r->validate(['version' => 'required|integer|min:1'])['version'];
                    abort_if((int) $version !== $row->version, 409);
                }
                $action = $r->route()->getName();
                if ($action === 'debts.pay') {
                    $data = $r->validate(['amount' => 'required|integer|min:1|max:999999999999', 'paid_on' => 'required|date_format:Y-m-d|after_or_equal:'.$row->started_on.'|before_or_equal:'.$today, 'note' => 'nullable|string|max:240', 'request_id' => 'required|uuid']);
                    abort_if($book->rows('debt_payments')->where('request_id', $data['request_id'])->exists(), 409);
                    abort_if($payments->count() >= 1000, 422);
                    abort_if((int) $data['amount'] > (int) $row->principal - $paid(), 422, 'Số trả vượt phần còn lại.');
                    $book->insert('debt_payments', ['debt_id' => $row->id] + $data);
                    $query->where('id', $id)->update(['version' => $row->version + 1, 'updated_at' => now()]);
                } elseif ($action === 'debts.void') {
                    $payment = $payments->where('id', $r->route('payment'))->whereNull('voided_at')->lockForUpdate()->first();
                    abort_unless($payment, 404);
                    $book->rows('debt_payments')->where('id', $payment->id)->update(['voided_at' => now(), 'updated_at' => now()]);
                    $query->where('id', $id)->update(['version' => $row->version + 1, 'updated_at' => now()]);
                } elseif ($action === 'debts.remove') {
                    abort_if($payments->exists(), 409, 'Khoản nợ đã có lịch sử, không xóa.');
                    $query->where('id', $id)->delete();
                } else {
                    $data = $r->validate(['counterparty' => 'required|string|max:100', 'direction' => 'required|in:lend,borrow', 'principal' => 'required|integer|min:1|max:999999999999', 'started_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.$today, 'due_on' => 'present|nullable|date_format:Y-m-d|after_or_equal:started_on|before_or_equal:2099-12-31', 'note' => 'nullable|string|max:240']);
                    if ($row) {
                        if ($payments->exists()) {
                            abort_if((int) $data['principal'] !== (int) $row->principal || $data['direction'] !== $row->direction || $data['started_on'] !== $row->started_on, 422, 'Giữ gốc, chiều vay và ngày bắt đầu khi đã có lịch sử.');
                        }
                        $query->where('id', $id)->update($data + ['version' => $row->version + 1, 'updated_at' => now()]);
                    } else {
                        abort_if($query->count() >= 100, 422);
                        $id = $book->insert('private_debts', $data);
                    }
                }
                $book->audit($action, (int) $id);

                return response()->noContent();
            }, 3);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } catch (QueryException) {
            abort(503, 'Không cập nhật được sổ nợ.');
        }
    }
}
