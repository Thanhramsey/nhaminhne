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

    public function authorize(?object $event = null): void
    {
        Gate::authorize('write-event', [$this->role, $event?->created_by]);
    }
}
