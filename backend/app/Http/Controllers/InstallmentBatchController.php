<?php

namespace App\Http\Controllers;

use App\Finance\Book;
use App\Finance\Entries;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

final class InstallmentBatchController
{
    public function __invoke(Request $r, string $scope, int $space)
    {
        $data = $r->validate([
            'request_id' => 'required|uuid',
            'paid_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.now('Asia/Ho_Chi_Minh')->toDateString(),
            'note' => 'nullable|string|max:240',
            'record_expense' => 'sometimes|boolean',
            'finance_wallet_id' => 'required_if:record_expense,1|integer|min:1',
            'finance_category_id' => 'required_if:record_expense,1|integer|min:1',
            'finance_request_id' => 'required_if:record_expense,1|uuid',
            'items' => 'required|array|list|min:1|max:120',
            'items.*' => 'array:contract_id,period_id,version',
            'items.*.contract_id' => 'required|integer|min:1',
            'items.*.period_id' => 'required|integer|min:1|distinct',
            'items.*.version' => 'required|integer|min:1',
        ]);
        try {
            return DB::transaction(function () use ($data, $scope, $space) {
                $book = Book::resolve($scope, $space);
                abort_unless($book->enabled, 409);
                $book->write();
                $request = strtolower($data['request_id']);
                // The first payment carries the batch UUID; the remaining keys are
                // deterministic UUIDs. A retry can never create a second batch.
                abort_if($book->rows('installment_payments')->where('request_id', $request)->exists(), 409);
                $items = collect($data['items'])->sortBy('period_id')->values();
                $contracts = $book->rows('installment_contracts')->whereIn('id', $items->pluck('contract_id')->unique())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $periods = $book->rows('installment_periods')->whereIn('id', $items->pluck('period_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $active = $book->rows('installment_payments')->whereIn('period_id', $items->pluck('period_id'))->whereNull('voided_at')->lockForUpdate()->pluck('period_id')->all();
                $counts = $items->countBy('contract_id');
                foreach ($items as $item) {
                    $contract = $contracts->get($item['contract_id']);
                    $period = $periods->get($item['period_id']);
                    abort_unless($contract && $period && (int) $period->contract_id === (int) $contract->id, 404);
                    $book->write((int) $contract->created_by);
                    abort_if($contract->closed || (int) $contract->version !== (int) $item['version'] || in_array($period->id, $active), 409);
                }
                foreach ($contracts as $contract) {
                    abort_if($book->rows('installment_payments')->where('contract_id', $contract->id)->count() + $counts->get($contract->id, 0) > 1000, 422);
                }
                $paymentIds = [];
                foreach ($items as $index => $item) {
                    $key = $index === 0 ? $request : (string) Uuid::uuid5($request, (string) $item['period_id']);
                    abort_if($book->rows('installment_payments')->where('request_id', $key)->exists(), 409);
                    $paymentIds[] = $book->insert('installment_payments', [
                        'contract_id' => $item['contract_id'], 'period_id' => $item['period_id'],
                        'created_by' => auth()->id(), 'amount' => $periods->get($item['period_id'])->amount,
                        'paid_on' => $data['paid_on'], 'note' => $data['note'] ?? null, 'request_id' => $key,
                    ]);
                }
                if (! empty($data['record_expense'])) {
                    $expenseTotal = $items->sum(fn ($item) => (int) $periods->get($item['period_id'])->amount);
                    abort_if($expenseTotal < 1 || $expenseTotal > 999999999999, 422, 'Tổng khoản chi phải nằm trong giới hạn Thu chi.');
                    $financeRequest = Request::create('/', 'POST', [
                        'wallet_id' => $data['finance_wallet_id'],
                        'category_id' => $data['finance_category_id'],
                        'amount' => $expenseTotal,
                        'occurred_on' => $data['paid_on'],
                        'kind' => 'expense',
                        'note' => 'Trả góp · ghi nhận nhiều kỳ',
                        'request_id' => $data['finance_request_id'],
                    ]);
                    Entries::save($book, $financeRequest, null);
                    $transactionId = $book->rows('transactions')->where('request_id', strtolower($data['finance_request_id']))->value('id') ?? abort(500);
                    $book->rows('installment_payments')->whereIn('id', $paymentIds)->update(['finance_book_id' => $book->id, 'finance_transaction_id' => $transactionId]);
                }
                foreach ($contracts as $contract) {
                    $book->rows('installment_contracts')->where('id', $contract->id)->update(['version' => $contract->version + 1, 'updated_at' => now()]);
                    $book->audit('installments.batch', (int) $contract->id);
                }

                return response()->noContent()->header('Cache-Control', 'private, no-store');
            }, 3);
        } catch (QueryException) {
            abort(503, 'Không ghi được các kỳ trả góp.');
        }
    }
}
