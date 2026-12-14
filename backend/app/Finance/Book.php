<?php

namespace App\Finance;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class Book
{
    private function __construct(public readonly int $id, public readonly string $role, public readonly bool $enabled) {}

    public static function resolve(string $scope, int $space, bool $create = false): self
    {
        $user = auth()->id();
        if ($scope === 'personal') {
            abort_unless($space === $user, 404);
            $role = 'owner';
            $key = 'owner_user_id';
            if ($create) {
                DB::table('users')->where('id', $user)->lockForUpdate()->first(['id']);
            }
        } else {
            abort_unless($scope === 'household', 404);
            $key = 'household_id';
            $role = DB::table('household_members')->where('household_id', $space)->where('user_id', $user)->lockForUpdate()->value('role');
            abort_unless($role, 404);
        }
        $query = DB::table('finance_books')->where($key, $space);
        $row = $query->lockForUpdate()->first();
        if (! $row && $create) {
            Gate::authorize('manage-space', $role);
            $id = DB::table('finance_books')->insertGetId([$key => $space, 'created_at' => now(), 'updated_at' => now()]);
            $book = new self($id, $role, false);
            foreach (['expense' => ['Ăn uống', 'Đi lại', 'Sinh hoạt', 'Sức khỏe', 'Chi khác'], 'income' => ['Lương', 'Thưởng', 'Thu khác']] as $kind => $names) {
                foreach ($names as $name) {
                    $book->insert('expense_categories', compact('name', 'kind'));
                }
            }

            Categories::add($book);

            return $book;
        }

        return new self($row?->id ?? 0, $role, (bool) ($row?->enabled));
    }

    public function manage(): void
    {
        Gate::authorize('manage-space', $this->role);
    }

    public function write(?int $creator = null): void
    {
        Gate::authorize('write-finance', [$this->role, $creator]);
    }

    public function rows(string $table): Builder
    {
        return DB::table($table)->where($table.'.book_id', $this->id);
    }

    public function insert(string $table, array $fields): int
    {
        return DB::table($table)->insertGetId(['book_id' => $this->id, 'created_at' => now(), 'updated_at' => now()] + $fields);
    }

    public function audit(string $action, ?int $record = null): void
    {
        DB::table('finance_audits')->insert(['book_id' => $this->id, 'actor_id' => auth()->id(), 'action' => $action, 'record_id' => $record, 'created_at' => now()]);
    }

    public function toggle(bool $enabled): void
    {
        $this->manage();
        if ($enabled === $this->enabled) {
            return;
        }
        DB::table('finance_books')->where('id', $this->id)->update(['enabled' => $enabled, 'updated_at' => now()]);
        if (! $enabled) {
            $this->rows('recurring_transactions')->whereNotNull('next_on')->update(['next_on' => null, 'updated_at' => now()]);
        }
        $this->audit($enabled ? 'enable' : 'disable');
    }
}
