<?php

namespace App\Http\Controllers;

use App\Finance\Book;
use App\Finance\Entries;
use App\Finance\InstallmentSchedule;
use App\Finance\InstallmentCycle;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class InstallmentController
{
    private function periods(Book $book)
    {
        return $book->rows('installment_periods')->leftJoin('installment_payments as payment', function ($join) {
            $join->on('payment.book_id', '=', 'installment_periods.book_id')->on('payment.period_id', '=', 'installment_periods.id')->whereNull('payment.voided_at');
        })->select('installment_periods.*', 'payment.id as payment_id', 'payment.paid_on', 'payment.created_by as paid_by', 'payment.note as payment_note')->orderBy('due_on')->orderBy('sequence');
    }

    private function describe($row, $periods, string $today, bool $statementCycle = false): object
    {
        if ($statementCycle) foreach ($periods as $period) {
            foreach (InstallmentCycle::dates($period->due_on) as $key => $value) $period->$key = $value;
            $period->overdue = !$period->payment_id && $period->payment_due_on < $today;
        }
        $paid = $periods->filter(fn ($p) => $p->payment_id);
        $row->paid_count = $paid->count();
        $row->paid_total = (string) $paid->sum('amount');
        $row->remaining = (string) ((int) $row->total - (int) $row->paid_total);
        $firstStatement = $statementCycle ? InstallmentCycle::dates($row->first_due_on)['statement_on'] : $row->first_due_on;
        $row->state = $row->paid_count === (int) $row->terms ? 'completed' : ($firstStatement > $today && $row->paid_count === 0 ? 'scheduled' : 'ongoing');
        $next = $periods->first(fn ($p) => ! $p->payment_id);
        $row->next_due_on = $next ? ($statementCycle ? $next->payment_due_on : $next->due_on) : null;
        $row->next_amount = $next ? (string) $next->amount : null;
        $row->overdue = (bool) ($next && $row->next_due_on < $today);
        $row->principal = (string) $row->principal;
        $row->total = (string) $row->total;
        $row->monthly_amount = $row->monthly_amount === null ? null : (string) $row->monthly_amount;
        $row->terms = (int) $row->terms;
        $row->closed = (bool) $row->closed;

        return $row;
    }

    public function __invoke(Request $r, string $scope, int $space)
    {
        try {
            $response = DB::transaction(function () use ($r, $scope, $space) {
                $book = Book::resolve($scope, $space);
                if (! $book->enabled) {
                    abort_unless($r->isMethodSafe(), 409, 'Sổ thu chi đang tắt.');

                    return response()->json(['enabled' => false]);
                }
                $id = $r->route('id');
                $contracts = $book->rows('installment_contracts');
                $row = $id ? (clone $contracts)->where('id', $id)->lockForUpdate()->first() : null;
                if ($id) {
                    abort_unless($row, 404);
                }
                if ($r->route()->getName() === 'installments.finance-link') {
                    abort_unless($row && ! $row->closed, 409);
                    $payment = $book->rows('installment_payments')->where('contract_id', $id)->where('id', $r->route('payment'))->lockForUpdate()->first() ?? abort(404);
                    abort_unless($payment->paid_on !== null && $payment->voided_at === null, 409, 'Chỉ bổ sung được khoản đã tích và có ngày đóng.');
                    abort_if($payment->finance_transaction_id, 409, 'Khoản này đã được ghi vào Thu chi.');
                    $book->write((int) $payment->created_by);
                    $input = $r->validate(['wallet_id' => 'required|integer|min:1', 'category_id' => 'required|integer|min:1', 'request_id' => 'required|uuid']);
                    Entries::save($book, Request::create('/', 'POST', [
                        'wallet_id' => $input['wallet_id'], 'category_id' => $input['category_id'], 'amount' => $payment->amount,
                        'occurred_on' => $payment->paid_on, 'kind' => 'expense', 'note' => mb_substr('Trả góp · '.$row->name, 0, 240),
                        'request_id' => $input['request_id'],
                    ]), null);
                    $transactionId = $book->rows('transactions')->where('request_id', strtolower($input['request_id']))->value('id') ?? abort(500);
                    $book->rows('installment_payments')->where('id', $payment->id)->update(['finance_book_id' => $book->id, 'finance_transaction_id' => $transactionId, 'updated_at' => now()]);

                    return response()->noContent()->header('Cache-Control', 'private, no-store');
                }
                $today = now('Asia/Ho_Chi_Minh')->toDateString();
                if ($r->isMethodSafe()) {
                    $r->validate(['cycle' => 'sometimes|in:calendar,statement21_due15']);
                    $statementCycle = $r->input('cycle') === 'statement21_due15';
                    if ($row) {
                        $input = $r->validate(['q' => 'nullable|string|max:100', 'page' => 'sometimes|integer|min:1|max:100000']);
                        $periods = $this->periods($book)->where('installment_periods.contract_id', $id)->get();
                        foreach ($periods as $p) {
                            $p->amount = (string) $p->amount;
                        }
                        $historyQuery = $book->rows('installment_payments')->where('installment_payments.contract_id', $id);
                        if (!empty($input['q'])) $historyQuery->where('installment_payments.note', 'like', '%'.$input['q'].'%');
                        $history = $historyQuery->join('installment_periods as period', function ($j) {
                            $j->on('period.book_id', '=', 'installment_payments.book_id')->on('period.id', '=', 'installment_payments.period_id');
                        })->select('installment_payments.*', 'period.sequence', 'period.due_on')->orderByDesc('installment_payments.id')->paginate(12);
                        foreach ($history as $p) {
                            $p->amount = (string) $p->amount;
                            $p->finance_linked = $p->finance_book_id !== null && $p->finance_transaction_id !== null;
                            unset($p->finance_book_id, $p->finance_transaction_id);
                        }

                        $row->history_count = $book->rows('installment_payments')->where('contract_id', $id)->count();

                        return response()->json(['enabled' => true, 'contract' => $this->describe($row, $periods, $today, $statementCycle), 'periods' => $periods, 'history' => $history->items(), 'history_page' => $history->currentPage(), 'history_last_page' => $history->lastPage()]);
                    }
                    $input = $r->validate(['month' => 'sometimes|date_format:Y-m|after_or_equal:2000-01|before_or_equal:2099-12']);
                    $month = $input['month'] ?? substr($today, 0, 7);
                    $periodMonth = $statementCycle ? CarbonImmutable::parse($month.'-01')->subMonth()->format('Y-m') : $month;
                    $periods = $this->periods($book)->get();
                    $grouped = $periods->groupBy('contract_id');
                    $items = $contracts->orderByDesc('id')->get();
                    $counts = $book->rows('installment_payments')->groupBy('contract_id')->selectRaw('contract_id,COUNT(*) as aggregate')->pluck('aggregate', 'contract_id');
                    $due = 0;
                    $covered = 0;
                    foreach ($items as $item) {
                        $all = $grouped->get($item->id, collect());
                        $this->describe($item, $all, $today, $statementCycle);
                        $item->history_count = (int) $counts->get($item->id, 0);
                        $period = $all->first(fn ($p) => substr($p->due_on, 0, 7) === $periodMonth);
                        if ($period) {
                            $period->amount = (string) $period->amount;
                        }
                        $item->month_period = $period;
                        if ($period) {
                            $due += (int) $period->amount;
                            if ($period->payment_id) {
                                $covered += (int) $period->amount;
                            }
                        }
                    }
                    $from = $month.'-01';
                    $to = CarbonImmutable::parse($from)->endOfMonth()->toDateString();
                    $actual = $book->rows('installment_payments')->whereNull('voided_at')->whereBetween('paid_on', [$from, $to])->sum('amount');

                    return response()->json(['enabled' => true, 'items' => $items, 'today' => $today, 'month' => $month, 'period_month' => $periodMonth, 'summary' => ['due' => (string) $due, 'covered' => (string) $covered, 'remaining' => (string) ($due - $covered), 'actual' => (string) $actual, 'undated' => (string) $book->rows('installment_payments')->whereNull('voided_at')->whereNull('paid_on')->sum('amount')]]);
                }
                $book->write($row?->created_by);
                abort_if($row && $row->closed, 409, 'Hồ sơ đã đóng.');
                if ($row) {
                    $v = $r->validate(['version' => 'required|integer|min:1'])['version'];
                    abort_if((int) $v !== $row->version, 409);
                }
                $action = $r->route()->getName();
                $payments = $book->rows('installment_payments')->where('contract_id', $id);
                if ($action === 'installments.check') {
                    $period = $book->rows('installment_periods')->where('contract_id', $id)->where('id', $r->route('period'))->lockForUpdate()->first() ?? abort(404);
                    $active = (clone $payments)->where('period_id', $period->id)->whereNull('voided_at')->lockForUpdate()->first();
                    $paid = (bool) $r->validate(['paid' => 'required|boolean'])['paid'];
                    if ($paid) {
                        abort_if($active, 409, 'Kỳ đã được ghi đóng.');
                        $input = $r->validate([
                            'paid_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.$today,
                            'note' => 'nullable|string|max:240', 'request_id' => 'required|uuid',
                            'record_expense' => 'sometimes|boolean',
                            'finance_wallet_id' => 'required_if:record_expense,1|integer|min:1',
                            'finance_category_id' => 'required_if:record_expense,1|integer|min:1',
                            'finance_request_id' => 'required_if:record_expense,1|uuid',
                        ]);
                        abort_if($book->rows('installment_payments')->where('request_id', $input['request_id'])->exists(), 409);
                        abort_if($payments->count() >= 1000, 422, 'Đã đủ 1000 lần ghi lịch sử cho hợp đồng.');
                        $recordExpense = ! empty($input['record_expense']);
                        $financeWallet = $input['finance_wallet_id'] ?? null;
                        $financeCategory = $input['finance_category_id'] ?? null;
                        $financeRequest = $input['finance_request_id'] ?? null;
                        unset($input['record_expense'], $input['finance_wallet_id'], $input['finance_category_id'], $input['finance_request_id']);
                        $paymentId = $book->insert('installment_payments', ['contract_id' => $id, 'period_id' => $period->id, 'created_by' => auth()->id(), 'amount' => $period->amount] + $input);
                        if ($recordExpense) {
                            $book->write();
                            Entries::save($book, Request::create('/', 'POST', [
                                'wallet_id' => $financeWallet, 'category_id' => $financeCategory,
                                'amount' => $period->amount, 'occurred_on' => $input['paid_on'], 'kind' => 'expense',
                                'note' => mb_substr('Trả góp · '.$row->name, 0, 240), 'request_id' => $financeRequest,
                            ]), null);
                            $transactionId = $book->rows('transactions')->where('request_id', strtolower($financeRequest))->value('id') ?? abort(500);
                            $book->rows('installment_payments')->where('id', $paymentId)->update(['finance_book_id' => $book->id, 'finance_transaction_id' => $transactionId, 'updated_at' => now()]);
                        }
                    } else {
                        abort_unless($active, 409, 'Kỳ chưa được ghi đóng.');
                        $payments->where('id', $active->id)->update(['voided_at' => now(), 'updated_at' => now()]);
                    }
                    $contracts->where('id', $id)->update(['version' => $row->version + 1, 'updated_at' => now()]);
                } elseif ($r->isMethod('delete')) {
                    abort_if($payments->exists(), 409, 'Hồ sơ có lịch sử; dùng quy trình đóng/xóa của chủ sổ.');
                    $book->rows('installment_periods')->where('contract_id', $id)->delete();
                    $contracts->where('id', $id)->delete();
                } else {
                    $input = $r->validate(['name' => 'required|string|max:100', 'provider' => 'nullable|string|max:100', 'principal' => 'required|integer|min:1|max:999999999999', 'total' => 'required|integer|min:1|max:999999999999', 'terms' => 'required|integer|min:1|max:120', 'first_due_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31', 'monthly_amount' => 'present|nullable|integer|min:1|max:999999999999', 'note' => 'nullable|string|max:240']);
                    $plan = InstallmentSchedule::make((int) $input['total'], (int) $input['terms'], $input['first_due_on'], isset($input['monthly_amount']) ? (int) $input['monthly_amount'] : null);
                    $locked = $row && $payments->exists();
                    if ($locked) {
                        foreach (['principal', 'total', 'terms', 'first_due_on', 'monthly_amount'] as $key) {
                            abort_if((string) ($input[$key] ?? '') !== (string) ($row->$key ?? ''), 422, 'Không sửa lịch tiền sau khi đã có lịch sử, kể cả đã bỏ tích.');
                        }
                    }
                    if ($row) {
                        $contracts->where('id', $id)->update($input + ['version' => $row->version + 1, 'updated_at' => now()]);
                    } else {
                        abort_if($contracts->count() >= 100, 422);
                        $id = $book->insert('installment_contracts', ['created_by' => auth()->id()] + $input);
                    }
                    if (! $locked) {
                        $book->rows('installment_periods')->where('contract_id', $id)->delete();
                        DB::table('installment_periods')->insert(array_map(fn ($p) => ['book_id' => $book->id, 'contract_id' => $id] + $p, $plan));
                    }
                }
                $book->audit($action, (int) $id);

                return response()->noContent();
            }, 3);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } catch (QueryException) {
            abort(503, 'Không cập nhật được trả góp.');
        }
    }
}
