<?php

namespace App\Activities;

use App\Spaces\Space;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class Family
{
    public readonly string $role;

    public function __construct(private int $id, bool $writing)
    {
        $this->role = Space::Family->members()->where('family_group_id', $id)->where('user_id', auth()->id())->lockForUpdate()->value('role') ?? abort(404);
        if ($writing) {
            Gate::authorize('participate', $this->role);
        }
    }

    private function members()
    {
        return Space::Family->members()->where('family_group_members.family_group_id', $this->id)
            ->join('users', 'users.id', '=', 'family_group_members.user_id')
            ->leftJoin('family_delegates as d', function ($j) {
                $j->on('d.user_id', '=', 'users.id')->on('d.family_group_id', '=', 'family_group_members.family_group_id');
            })->leftJoin('household_members as h', function ($j) {
                $j->on('h.user_id', '=', 'users.id')->on('h.household_id', '=', 'd.household_id')->where('h.role', 'owner');
            })->leftJoin('households', 'households.id', '=', 'h.household_id')
            ->whereIn('family_group_members.role', ['member', 'owner'])->orderBy('users.id')
            ->get(['users.id', 'users.name', 'h.household_id', 'households.name as household']);
    }

    public function overview(): array
    {
        $groups = DB::table('expense_groups')->where('family_group_id', $this->id)
            ->whereIn('id', DB::table('expense_group_members')->where('user_id', auth()->id())->select('expense_group_id'))->orderByDesc('id')->get(['id', 'title', 'plan_id']);
        $plans = DB::table('plans')->where('family_group_id', $this->id)->orderByDesc('id')->get(['id', 'title', 'chosen_option_id']);

        return ['people' => $this->members(), 'groups' => $groups, 'plans' => $plans];
    }

    public function delegate(Request $r): void
    {
        $home = $r->validate(['household_id' => 'present|nullable|integer|min:1'])['household_id'];
        $where = ['family_group_id' => $this->id, 'user_id' => auth()->id()];
        DB::table('family_delegates')->where($where)->delete();
        if ($home) {
            Space::Household->check((int) $home, true);
            abort_if(DB::table('family_delegates')->where('family_group_id', $this->id)->where('household_id', $home)->exists(), 409);
            DB::table('family_delegates')->insert($where + ['household_id' => $home]);
        }
        Space::Family->audit($this->id, 'delegate.change');
    }

    public function createGroup(Request $r): int
    {
        $data = $r->validate(['title' => 'required|string|max:100', 'plan_id' => 'nullable|integer|min:1', 'members' => 'required|array|list|min:2|max:100', 'members.*.user_id' => 'required|integer|distinct', 'members.*.household_id' => 'nullable|integer|min:1']);
        $people = $this->members()->keyBy('id');
        abort_unless(in_array(auth()->id(), array_column($data['members'], 'user_id')), 422);
        if (! empty($data['plan_id'])) {
            $this->plan((int) $data['plan_id']);
        }
        $group = $this->create('expense_groups', $data['title'], ['plan_id' => $data['plan_id'] ?? null]);
        foreach ($data['members'] as $member) {
            $user = $people->get((int) $member['user_id']) ?? abort(404);
            $home = $member['household_id'] ?? null;
            abort_if($home && (int) $home !== $user->household_id, 404);
            DB::table('expense_group_members')->insert(['expense_group_id' => $group, 'user_id' => $user->id, 'household_id' => $home, 'label' => $home ? $user->household : $user->name]);
        }

        return $group;
    }

    public function create(string $table, string $title, array $extra = []): int
    {
        $id = DB::table($table)->insertGetId(['title' => $title, 'family_group_id' => $this->id, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()] + $extra);
        Space::Family->audit($this->id, $table.'.create', $id);

        return $id;
    }

    public function plan(int $id): object
    {
        return DB::table('plans')->where('family_group_id', $this->id)->where('id', $id)->lockForUpdate()->first() ?? abort(404);
    }
}
