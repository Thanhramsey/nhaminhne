<?php

namespace App\Activities;

use App\Spaces\Space;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Group
{
    private array $ids;

    private object $group;

    public function __construct(private int $family, private int $id)
    {
        $this->group = DB::table('expense_groups')->where('family_group_id', $family)->where('id', $id)->lockForUpdate()->first() ?? abort(404);
        $this->ids = $this->rows('expense_group_members')->orderBy('user_id')->pluck('user_id')->all();
        abort_unless(in_array(auth()->id(), $this->ids, true), 404);
    }

    private function rows(string $table): Builder
    {
        return DB::table($table)->where('expense_group_id', $this->id);
    }

    private function insert(string $table, array $data): int
    {
        return DB::table($table)->insertGetId(['expense_group_id' => $this->id, 'created_at' => now(), 'updated_at' => now()] + $data);
    }

    private function active(): array
    {
        return Space::Family->members()->where('family_group_id', $this->family)->whereIn('user_id', $this->ids)->whereIn('role', ['owner', 'member'])->pluck('user_id')->all();
    }

    public function details(): array
    {
        $members = $this->rows('expense_group_members')->orderBy('user_id')->get(['user_id', 'label', 'household_id']);
        $active = $this->active();
        $expenses = $this->rows('shared_expenses')->orderByDesc('id')->get(['id', 'title', 'amount', 'payer_id', 'method', 'created_by', 'created_at', 'voided_at']);
        $allocations = $this->rows('expense_allocations')->orderBy('user_id')->get(['shared_expense_id', 'user_id', 'units', 'amount'])->groupBy('shared_expense_id');
        $settlements = $this->rows('settlements')->orderByDesc('id')->get(['id', 'sender_id', 'recipient_id', 'amount', 'status', 'created_at', 'updated_at']);
        $balances = array_fill_keys($this->ids, 0);
        $total = 0;
        foreach ($expenses as $expense) {
            $expense->shares = $allocations->get($expense->id);
            if ($expense->voided_at) {
                continue;
            }
            $total += $expense->amount;
            $balances[$expense->payer_id] += $expense->amount;
            foreach ($expense->shares as $share) {
                $balances[$share->user_id] -= $share->amount;
            }
        }
        $reserved = array_fill_keys($this->ids, 0);
        foreach ($settlements as $payment) {
            if ($payment->status === 'received') {
                $balances[$payment->sender_id] += $payment->amount;
                $balances[$payment->recipient_id] -= $payment->amount;
            } elseif ($payment->status === 'pending') {
                $reserved[$payment->sender_id] += $payment->amount;
                $reserved[$payment->recipient_id] -= $payment->amount;
            }
        }
        $available = $balances;
        foreach ($members as $member) {
            $key = $member->user_id;
            $member->active = in_array($key, $active, true);
            $member->balance = $balances[$key];
            if ($reserved[$key] !== 0 || ! $member->active) {
                $available[$key] = 0;
            }
        }
        $suggestions = Split::suggest($available);

        return ['creator' => $this->group->created_by] + compact('members', 'expenses', 'settlements', 'total', 'suggestions');
    }

    public function expense(Request $r): void
    {
        $data = $r->validate(['request_id' => 'required|uuid', 'title' => 'required|string|max:120', 'amount' => 'required|integer|min:1|max:999999999999', 'method' => 'required|in:equal,percent,fixed,weight', 'payer_id' => 'required|integer', 'shares' => 'required|array|list|min:1|max:100', 'shares.*.user_id' => 'required|integer|distinct', 'shares.*.units' => 'required|integer|min:1|max:999999999999']);
        $active = $this->active();
        $weights = [];
        foreach ($data['shares'] as $share) {
            $key = (int) $share['user_id'];
            abort_unless(in_array($key, $active, true), 404);
            $weights[$key] = $data['method'] === 'equal' ? 1 : (int) $share['units'];
        }
        abort_unless(in_array((int) $data['payer_id'], $active, true), 404);
        $amounts = Split::amounts((int) $data['amount'], $data['method'], $weights);
        abort_if($this->rows('shared_expenses')->where('request_id', $data['request_id'])->exists(), 409);
        abort_if($this->rows('shared_expenses')->count() >= 1000, 422);
        unset($data['shares']);
        $id = $this->insert('shared_expenses', ['created_by' => auth()->id()] + $data);
        foreach ($amounts as $user => $amount) {
            DB::table('expense_allocations')->insert(['expense_group_id' => $this->id, 'shared_expense_id' => $id, 'user_id' => $user, 'units' => $weights[$user], 'amount' => $amount]);
        }
        Space::Family->audit($this->family, 'expense.create', $id);
    }

    public function void(int $id): void
    {
        $row = $this->rows('shared_expenses')->where('id', $id);
        $item = $row->first() ?? abort(404);
        abort_unless(in_array(auth()->id(), [$this->group->created_by, $item->created_by], true), 403);
        abort_if($item->voided_at, 409);
        $row->update(['voided_at' => now(), 'updated_at' => now()]);
        Space::Family->audit($this->family, 'expense.void', $id);
    }

    public function pay(Request $r): void
    {
        $data = $r->validate(['request_id' => 'required|uuid', 'recipient_id' => 'required|integer', 'amount' => 'required|integer|min:1|max:999999999999999']);
        $sender = auth()->id();
        $recipient = (int) $data['recipient_id'];
        abort_unless(in_array($recipient, $this->active(), true), 404);
        abort_if($this->rows('settlements')->where('request_id', $data['request_id'])->exists(), 409);
        $offer = collect($this->details()['suggestions'])->first(fn ($p) => $p['sender_id'] === $sender && $p['recipient_id'] === $recipient);
        abort_unless($offer && (int) $data['amount'] === $offer['amount'], 409);
        $id = $this->insert('settlements', ['sender_id' => $sender] + $data);
        Space::Family->audit($this->family, 'settlement.pending', $id);
    }

    public function confirm(Request $r, int $id): void
    {
        $status = $r->validate(['status' => 'required|in:received,rejected,cancelled'])['status'];
        $query = $this->rows('settlements')->where('id', $id);
        $payment = $query->first() ?? abort(404);
        abort_unless(auth()->id() === ($status === 'cancelled' ? $payment->sender_id : $payment->recipient_id), 403);
        abort_unless($query->where('status', 'pending')->update(['status' => $status, 'updated_at' => now()]), 409);
        Space::Family->audit($this->family, 'settlement.'.$status, $id);
    }
}
