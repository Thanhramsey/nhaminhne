<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ChildController
{
    private function sharedWith(int $user)
    {
        return DB::table('child_household_shares as shares')
            ->join('household_members as readers', 'readers.household_id', '=', 'shares.household_id')
            ->where('readers.user_id', $user)->select('shares.child_id');
    }

    private function shares()
    {
        return DB::table('child_household_shares')->join('households', 'households.id', '=', 'household_id');
    }

    private function editors(array $ids)
    {
        return DB::table('child_editors as e')->join('household_members as m', fn ($j) => $j->on('m.user_id', '=', 'e.user_id')->on('m.household_id', '=', 'e.household_id'))
            ->whereIn('e.child_id', $ids)->whereIn('m.role', ['owner', 'member'])->get(['e.child_id', 'e.user_id'])->groupBy('child_id');
    }

    private function describe($child, int $user, $share, $editors): array
    {
        return ['id' => $child->id, 'name' => $child->name, 'birth_on' => $child->birth_on, 'note' => $child->note, 'version' => $child->version,
            'can_manage' => (int) $child->owner_user_id === $user,
            'can_edit_records' => (int) $child->owner_user_id === $user || $editors->contains('user_id', $user),
            'editor_ids' => (int) $child->owner_user_id === $user ? $editors->pluck('user_id')->values()->all() : [],
            'shared_household_id' => $share?->id, 'shared_household_name' => $share?->name];
    }

    public function __invoke(Request $r)
    {
        try {
            $response = DB::transaction(function () use ($r) {
                $user = auth()->id();
                DB::table('users')->where('id', $user)->lockForUpdate()->first(['id']);
                $profiles = DB::table('child_profiles')->where('owner_user_id', $user);
                $readable = DB::table('child_profiles')->where(fn ($q) => $q->where('owner_user_id', $user)->orWhereIn('id', $this->sharedWith($user)));
                if ($r->isMethodSafe() && $r->has('household')) {
                    $household = $r->validate(['household' => 'required|integer|min:1'])['household'];
                    abort_unless(DB::table('household_members')->where('household_id', $household)->where('user_id', $user)->exists(), 404);
                    $readable->whereIn('id', DB::table('child_household_shares')->where('household_id', $household)->select('child_id'));
                }
                $id = $r->route('id');
                $child = $id ? (clone $readable)->where('id', $id)->lockForUpdate()->first() : null;
                if ($id) {
                    abort_unless($child, 404);
                }
                $records = DB::table('child_records')->where('child_id', $id);
                $today = now('Asia/Ho_Chi_Minh')->toDateString();
                if ($r->isMethodSafe()) {
                    $r->validate(['page' => 'sometimes|integer|min:1|max:100000']);
                    if (! $child) {
                        $items = $r->has('household') ? $readable : $profiles;
                        $households = DB::table('household_members')->join('households', 'households.id', '=', 'household_id')->where('user_id', $user)->whereIn('role', ['owner', 'member'])->orderBy('households.id')->get(['households.id', 'households.name']);
                        $members = DB::table('household_members as m')->join('users', 'users.id', '=', 'm.user_id')->whereIn('m.household_id', $households->pluck('id'))->where('m.user_id', '!=', $user)->orderBy('users.id')->get(['m.household_id', 'm.user_id', 'm.role', 'users.name'])->groupBy('household_id');
                        foreach ($households as $h) {
                            $h->members = $members->get($h->id, collect())->values();
                        }

                        $items = $items->orderBy('id')->get();
                        $shares = $this->shares()->whereIn('child_id', $items->pluck('id'))->get(['child_id', 'households.id', 'households.name'])->keyBy('child_id');
                        $editors = $this->editors($items->pluck('id')->all());

                        return response()->json(['items' => $items->map(fn ($p) => $this->describe($p, $user, $shares->get($p->id), $editors->get($p->id, collect()))), 'households' => $households]);
                    }
                    $page = $records->orderByDesc('recorded_on')->orderByDesc('id')->paginate(24);
                    foreach ($page as $item) {
                        $item->height_cm = $item->height_cm === null ? null : (string) $item->height_cm;
                        $item->weight_kg = $item->weight_kg === null ? null : (string) $item->weight_kg;
                    }

                    return response()->json(['child' => $this->describe($child, $user, $this->shares()->where('child_id', $child->id)->first(['households.id', 'households.name']), $this->editors([(int) $id])->get($id, collect())), 'items' => $page->items(), 'count' => $page->total(), 'last_page' => $page->lastPage()]);
                }
                $recordAction = str_starts_with($r->route()->getName(), 'children.record-');
                if ($child && (int) $child->owner_user_id !== $user) {
                    abort_unless($recordAction, 403);
                    $grant = DB::table('child_editors as e')->join('household_members as m', fn ($j) => $j->on('m.user_id', '=', 'e.user_id')->on('m.household_id', '=', 'e.household_id'))
                        ->where('e.child_id', $id)->where('e.user_id', $user)->whereIn('m.role', ['owner', 'member'])->lockForUpdate()->first();
                    abort_unless($grant, 403);
                }
                if ($child) {
                    $version = $r->validate(['version' => 'required|integer|min:1'])['version'];
                    abort_if((int) $version !== $child->version, 409);
                }
                $action = $r->route()->getName();
                $subject = (int) $id;
                if (str_starts_with($action, 'children.record-')) {
                    $recordId = $r->route('record');
                    $record = $recordId ? (clone $records)->where('id', $recordId)->lockForUpdate()->first() : null;
                    if ($recordId) {
                        abort_unless($record, 404);
                    }
                    if ($r->isMethod('delete')) {
                        $records->where('id', $recordId)->delete();
                        $subject = (int) $recordId;
                    } else {
                        $data = $r->validate(['kind' => 'required|in:milestone,growth,school,vaccine', 'status' => 'required|in:planned,done', 'recorded_on' => 'required|date_format:Y-m-d|after_or_equal:'.$child->birth_on.'|before_or_equal:2099-12-31', 'title' => 'required|string|max:100', 'height_cm' => ['nullable', 'numeric', 'gt:0', 'max:300', 'regex:/\\A[0-9]{1,3}(?:\\.[0-9])?\\z/'], 'weight_kg' => ['nullable', 'numeric', 'gt:0', 'max:500', 'regex:/\\A[0-9]{1,3}(?:\\.[0-9]{1,3})?\\z/'], 'note' => 'nullable|string|max:500']);
                        if (in_array($data['kind'], ['milestone', 'growth'], true)) {
                            abort_unless($data['status'] === 'done', 422);
                        }
                        if ($data['status'] === 'done') {
                            abort_if($data['recorded_on'] > $today, 422);
                        }
                        if ($data['kind'] === 'growth') {
                            abort_if(empty($data['height_cm']) && empty($data['weight_kg']), 422);
                        } else {
                            $data['height_cm'] = null;
                            $data['weight_kg'] = null;
                        }
                        if ($record) {
                            $records->where('id', $recordId)->update($data + ['updated_at' => now()]);
                            $subject = (int) $recordId;
                        } else {
                            abort_if($records->count() >= 2000, 422);
                            $subject = DB::table('child_records')->insertGetId(['child_id' => $id, 'created_at' => now(), 'updated_at' => now()] + $data);
                        }
                    }
                    DB::table('child_profiles')->where('id', $id)->where('owner_user_id', $child->owner_user_id)->update(['version' => $child->version + 1, 'updated_at' => now()]);
                } elseif ($r->isMethod('delete')) {
                    $confirm = $r->validate(['confirmation' => 'required|string|max:100'])['confirmation'];
                    abort_unless(hash_equals($child->name, $confirm), 422);
                    $profiles->where('id', $id)->delete();
                } else {
                    $data = $r->validate(['name' => 'required|string|max:100', 'birth_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.$today, 'note' => 'nullable|string|max:240']);
                    $sharing = $r->validate(['shared_household_id' => 'sometimes|nullable|integer|min:1', 'editor_ids' => 'sometimes|array|list|max:100', 'editor_ids.*' => 'required|integer|min:1|distinct']);
                    $oldShare = $child ? DB::table('child_household_shares')->where('child_id', $id)->first() : null;
                    $household = array_key_exists('shared_household_id', $sharing) ? $sharing['shared_household_id'] : $oldShare?->household_id;
                    if ($household !== null) {
                        $role = DB::table('household_members')->where('household_id', $household)->where('user_id', $user)->lockForUpdate()->value('role');
                        abort_unless($role, 404);
                        abort_unless(in_array($role, ['owner', 'member'], true), 403);
                    }
                    if (array_key_exists('editor_ids', $sharing)) {
                        abort_if(count($sharing['editor_ids']) && ! $household, 422);
                        foreach ($sharing['editor_ids'] as $editor) {
                            abort_if((int) $editor === $user, 422);
                            $role = DB::table('household_members')->where('household_id', $household)->where('user_id', $editor)->lockForUpdate()->value('role');
                            abort_unless($role, 404);
                            abort_unless(in_array($role, ['owner', 'member'], true), 422);
                        }
                    }
                    if ($child) {
                        abort_if($records->exists() && $data['birth_on'] !== $child->birth_on, 422, 'Không đổi ngày sinh khi đã có nhật ký.');
                        $profiles->where('id', $id)->update($data + ['version' => $child->version + 1, 'updated_at' => now()]);
                    } else {
                        abort_if($profiles->count() >= 20, 422);
                        $subject = DB::table('child_profiles')->insertGetId(['owner_user_id' => $user, 'created_at' => now(), 'updated_at' => now()] + $data);
                    }
                    $profileId = $child?->id ?? $subject;
                    if (array_key_exists('shared_household_id', $sharing) && (int) ($oldShare?->household_id ?? 0) !== (int) ($household ?? 0)) {
                        DB::table('child_household_shares')->where('child_id', $profileId)->delete();
                        if ($household !== null) {
                            DB::table('child_household_shares')->insert(['child_id' => $profileId, 'owner_user_id' => $user, 'household_id' => $household, 'created_at' => now(), 'updated_at' => now()]);
                        }
                    }
                    if (array_key_exists('editor_ids', $sharing)) {
                        DB::table('child_editors')->where('child_id', $profileId)->delete();
                        foreach ($sharing['editor_ids'] as $editor) {
                            DB::table('child_editors')->insert(['child_id' => $profileId, 'user_id' => $editor, 'household_id' => $household, 'created_at' => now(), 'updated_at' => now()]);
                        }
                    }
                }
                DB::table('child_audits')->insert(['owner_user_id' => $child?->owner_user_id ?? $user, 'actor_user_id' => $user, 'action' => $action, 'record_id' => $subject, 'created_at' => now()]);

                return response()->noContent();
            }, 3);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } catch (QueryException) {
            abort(503, 'Không cập nhật được sổ của bé.');
        }
    }
}
