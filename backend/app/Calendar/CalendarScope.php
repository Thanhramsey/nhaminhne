<?php

namespace App\Calendar;

use App\Spaces\Space;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CalendarScope
{
    public readonly string $key;

    public readonly string $role;

    public function __construct(string $scope, public readonly int $id, bool $lock = false)
    {
        if ($scope === 'personal') {
            abort_unless(auth()->id() === $id, 404);
            $this->role = 'owner';
            $this->key = 'owner_user_id';

            return;
        }
        $space = Space::tryFrom($scope);
        abort_unless($space, 404);
        $this->key = $space->key();
        $query = $space->members()->where($this->key, $id)->where('user_id', auth()->id());
        $role = ($lock ? $query->lockForUpdate() : $query)->value('role');
        abort_unless($role, 404);
        $this->role = $role;
    }

    public function events(): Builder
    {
        return DB::table('events')->where($this->key, $this->id);
    }

    public function readableEvents(bool $includeFamily = true): Builder
    {
        if (!$includeFamily || $this->key !== 'household_id') return $this->events();
        return DB::table('events')->where(function ($q) {
            $q->where($this->key, $this->id)->orWhereIn('family_group_id', DB::table('family_group_members')->where('user_id', auth()->id())->select('family_group_id'));
        });
    }

    public function authorize(?object $event = null): void
    {
        Gate::authorize('write-event', [$this->role, $event?->created_by]);
    }
}
