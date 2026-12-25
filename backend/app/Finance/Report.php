<?php

namespace App\Finance;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Profiles\ChildPhoto;
use App\Profiles\ChildVideoParts;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV;
use OpenSpout\Writer\XLSX;

final class Report
{
    private Builder $range;

    private string $month;

    private int $page;

    public function __construct(private Book $book, Request $request)
    {
        $input = $request->validate(['from' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01', 'to' => 'required|date_format:Y-m-d|after_or_equal:from|before_or_equal:2099-12-31', 'page' => 'sometimes|integer|min:1|max:1000000']);
        $this->range = $book->rows('transactions')->whereBetween('transactions.occurred_on', [$input['from'], $input['to']])->where('transactions.kind', '!=', 'received');
        $filters = $request->validate([
            'category_id' => 'nullable|integer|min:1',
            'q' => 'nullable|string|max:100',
        ]);
        if (! empty($filters['category_id'])) {
            abort_unless($book->rows('expense_categories')->where('id', $filters['category_id'])->exists(), 404);
            $this->range->where('transactions.category_id', $filters['category_id']);
        }
        $term = trim($filters['q'] ?? '');
        if ($term !== '') {
            $this->range->where('transactions.note', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%');
        }
        $this->month = substr($input['to'], 0, 7).'-01';
        $this->page = (int) ($input['page'] ?? 1);
    }

    private function entries(?Builder $visible = null): Builder
    {
        $query = clone $this->range;
        if ($visible) {
            $query->joinSub($visible, 'visible', fn ($join) => $join->on('visible.id', '=', 'transactions.id'));
        }

        return $query
            ->leftJoin('transactions as target', function ($join) {
                $join->on('target.book_id', '=', 'transactions.book_id')->on('target.transfer_group_id', '=', 'transactions.transfer_group_id')->where('target.kind', 'received');
            })->join('wallets as w', 'w.id', '=', 'transactions.wallet_id')
            ->leftJoin('wallets as dest', 'dest.id', '=', 'target.wallet_id')
            ->leftJoin('expense_categories as c', 'c.id', '=', 'transactions.category_id')
            ->leftJoin('users as author', 'author.id', '=', 'transactions.created_by')
            ->select('transactions.id', 'transactions.wallet_id', 'transactions.category_id', 'transactions.amount', 'transactions.kind', 'transactions.note', 'transactions.occurred_on', 'transactions.created_by', 'transactions.version', 'transactions.rule_id', 'w.name as wallet', 'c.name as category', 'target.wallet_id as to_wallet_id', 'dest.name as destination')
            ->addSelect('author.name as created_by_name')
            ->orderByDesc('transactions.occurred_on')->orderByDesc('transactions.id');
    }

    public function data(): array
    {
        $book = $this->book;
        $balances = $book->rows('transactions')->groupBy('wallet_id')->selectRaw("wallet_id, sum(case when kind in ('income','received') then cast(amount as signed) else -cast(amount as signed) end) as delta");
        $wallets = $book->rows('wallets')->whereNull('deleted_at')->leftJoinSub($balances, 'b', 'b.wallet_id', '=', 'wallets.id')->selectRaw('wallets.*, opening + coalesce(b.delta,0) as balance')->orderBy('wallets.id')->get();
        foreach ($wallets as $w) {
            $w->balance = (string) $w->balance;
        }
        $month = $this->month;
        $monthEnd = date('Y-m-t', strtotime($month));
        $budget = $book->rows('budgets')->where('month', $month)->value('amount');
        $spent = $book->rows('transactions')->whereBetween('occurred_on', [$month, $monthEnd])->where('kind', 'expense')->sum('amount');
        $breakdown = (clone $this->range)->where('kind', 'expense')->groupBy('category_id')->selectRaw('category_id,sum(amount) as total')->get();
        foreach ($breakdown as $row) {
            $row->total = (string) $row->total;
        }
        $total = (clone $this->range)->count();
        $visible = (clone $this->range)->select('transactions.id')->orderByDesc('transactions.occurred_on')->orderByDesc('transactions.id')->forPage($this->page, 20);
        $page = new LengthAwarePaginator($this->entries($visible)->get(), $total, 20, $this->page);
        $photos = $book->rows('finance_transaction_photos')->whereIn('transaction_id', collect($page->items())->pluck('id'))->orderBy('id')->get(['id', 'transaction_id', 'mime'])->groupBy('transaction_id');
        // Resolve the route only after Book has checked the requested scope.
        $routeScope = request()->route('scope');
        $routeSpace = request()->route('space');
        foreach ($page->items() as $entry) {
            $entry->photos = $photos->get($entry->id, collect())->map(fn ($photo) => ['id' => $photo->id, 'mime' => $photo->mime, 'url' => '/api/v1/finance/'.$routeScope.'/'.$routeSpace.'/transactions/'.$entry->id.'/photos/'.$photo->id])->values();
        }
        $totals = (clone $this->range)->selectRaw("COALESCE(SUM(CASE WHEN kind = 'income' THEN amount ELSE 0 END),0) AS income, COALESCE(SUM(CASE WHEN kind = 'expense' THEN amount ELSE 0 END),0) AS expense")->first();

        $archivedWallets = $book->role === 'owner'
            ? $book->rows('wallets')->whereNotNull('deleted_at')->leftJoinSub($balances, 'b', 'b.wallet_id', '=', 'wallets.id')->selectRaw('wallets.id, wallets.name, wallets.kind, wallets.version, wallets.deleted_at, opening + coalesce(b.delta,0) as balance')->orderBy('wallets.id')->get()
            : [];
        foreach ($archivedWallets as $wallet) {
            $wallet->balance = (string) $wallet->balance;
        }

        return ['media_limits' => ['video_bytes' => ChildVideoParts::MAX_BYTES, 'part_bytes' => ChildPhoto::limits()['part_bytes']], 'wallets' => $wallets, 'categories' => $book->rows('expense_categories')->whereNull('deleted_at')->orderBy('id')->get(),
            'archived_wallets' => $archivedWallets,
            'archived_categories' => $book->rows('expense_categories')->whereNotNull('deleted_at')->orderBy('id')->get(),
            'income' => (string) $totals->income,
            'expense' => (string) $totals->expense,
            'breakdown' => $breakdown, 'month' => $month, 'budget' => $budget, 'spent' => (string) $spent,
            'items' => $page->items(), 'last_page' => $page->lastPage(), 'count' => $page->total(),
            'rules' => $book->rows('recurring_transactions')->whereNotNull('next_on')->orderBy('next_on')->get()];
    }

    private static function safe(?string $text): string
    {
        $text = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $text ?? '');

        return preg_match('/^[\s\p{Z}\p{Cf}]*[=+@\-]/u', $text) ? "'".$text : $text;
    }

    public function download(string $format)
    {
        $this->book->manage();
        $writer = $format === 'xlsx' ? new XLSX\Writer : new CSV\Writer;
        $path = tempnam(sys_get_temp_dir(), 'nm-export-');
        abort_if(! $path, 500);
        try {
            $writer->openToFile($path);
            $writer->addRow(Row::fromValues(['Ngày', 'Loại', 'Ví', 'Ví nhận', 'Danh mục', 'Số tiền (VND)', 'Ghi chú', 'Người ghi']));
            $types = ['income' => 'Thu', 'expense' => 'Chi', 'transfer' => 'Chuyển ví'];
            foreach ($this->entries()->lazy(1000) as $row) {
                $writer->addRow(Row::fromValues([$row->occurred_on, $types[$row->kind], self::safe($row->wallet), self::safe($row->destination), self::safe($row->category), (int) $row->amount, self::safe($row->note), self::safe($row->created_by_name)]));
            }
            $writer->close();
            $this->book->audit('export.'.$format);
            $mime = $format === 'xlsx' ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8';

            return response()->download($path, 'thu-chi.'.$format, ['Content-Type' => $mime])->deleteFileAfterSend();
        } catch (\Throwable) {
            if (is_file($path)) {
                unlink($path);
            }
            abort(500, 'Không xuất được tệp.');
        }
    }
}
