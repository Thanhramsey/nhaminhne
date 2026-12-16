<?php

namespace App\Spaces;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

enum Space: string
{
    case Household = 'household';
    case Family = 'family_group';

    public function key(): string
    {
        return $this->value.'_id';
    }

    public function members(): Builder
    {
        return DB::table($this->value.'_members');
    }

    public function spaces(): Builder
    {
        return DB::table($this->value.'s');
    }

    public function forUser(User $user)
    {
        $table = $this->value.'s';

        return $this->members()->where('user_id', $user->id)->join($table, $table.'.id', '=', $this->key())->get(['id', 'name', 'role'])->map(fn ($row) => ['type' => $this->value, 'account_admin' => $this === self::Family && FamilyAdministration::allowed($row->id, $user->id, $row->role)] + (array) $row);
    }

    public function check(int $id, bool $manage = false): void
    {
        $membership = $this->members()->where($this->key(), $id)->where('user_id', auth()->id());
        $role = ($manage ? $membership->lockForUpdate() : $membership)->value('role');
        abort_unless($role, 404);
        if ($manage) {
            Gate::authorize('manage-space', $role);
        }
    }

    public function audit(int $id, string $action, ?int $subject = null): void
    {
        DB::table('audit_logs')->insert(['actor_id' => auth()->id(), $this->key() => $id, 'action' => $action, 'subject_id' => $subject, 'created_at' => now()]);
    }

    public function add(int $id, int $user, string $role): void
    {
        $this->members()->insert([$this->key() => $id, 'user_id' => $user, 'role' => $role, 'created_at' => now(), 'updated_at' => now()]);
    }
}
