<?php

namespace App\Http\Controllers;

use App\Spaces\Space;
use App\Spaces\FamilyAdministration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SpaceController
{
    public function rename(Request $r, Space $type, int $id)
    {
        $data = $r->validate(['name' => 'required|string|max:80', 'expected_name' => 'required|string|max:80']);

        return DB::transaction(function () use ($data, $type, $id) {
            $space = $type->spaces()->where('id', $id)->lockForUpdate()->first(['name']) ?? abort(404);
            if ($type === Space::Family) FamilyAdministration::check($id);
            else $type->check($id, true);
            abort_unless($space->name === $data['expected_name'], 409, 'Tên đã được thay đổi. Tải lại danh sách trước khi sửa.');
            $type->spaces()->where('id', $id)->update(['name' => $data['name'], 'updated_at' => now()]);
            $type->audit($id, 'rename');

            return response()->noContent();
        });
    }

    public function create(Request $r, Space $type)
    {
        $data = $r->validate(['name' => 'required|string|max:80']);

        return DB::transaction(function () use ($data, $type) {
            $id = $type->spaces()->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
            $type->add($id, auth()->id(), 'owner');
            $type->audit($id, 'create');

            return response()->json(['id' => $id], 201);
        });
    }

    public function show(Space $type, int $id)
    {
        $type->check($id);
        $members = $type->members()->where($type->key(), $id)->join('users', 'users.id', '=', 'user_id')->get(['user_id', 'name', 'role']);
        $invites = [];
        if ($members->firstWhere('user_id', auth()->id())->role === 'owner') {
            $invites = DB::table('invitations')->where($type->key(), $id)->whereNull('used_at')->whereNull('revoked_at')->where('expires_at', '>', now())->get(['id', 'email', 'role', 'expires_at']);
        }

        return ['members' => $members, 'invitations' => $invites];
    }

    public function change(Request $r, Space $type, int $id, int $user)
    {
        return DB::transaction(function () use ($r, $type, $id, $user) {
            $type->check($id, true);
            $query = $type->members()->where($type->key(), $id)->where('user_id', $user);
            $role = $query->lockForUpdate()->value('role');
            abort_unless($role, 404);
            abort_if($role === 'owner', 403);
            if ($r->isMethod('delete')) {
                $query->delete();
                if ($type === Space::Family) {
                    DB::table('profile_family_shares')->where(['family_group_id' => $id, 'user_id' => $user])->delete();
                }
                $action = 'remove';
                DB::table('users')->where('id', $user)->where('active_'.$type->key(), $id)->update(['active_'.$type->key() => null]);
            } else {
                $data = $r->validate(['role' => 'required|in:member,viewer']);
                $query->update($data + ['updated_at' => now()]);
                $action = 'role:'.$data['role'];
            }
            if ($type === Space::Family && in_array($action, ['remove', 'role:viewer'], true)) {
                DB::table('family_delegates')->where('family_group_id', $id)->where('user_id', $user)->delete();
            }
            $type->audit($id, $action, $user);

            return response()->noContent();
        });
    }
}
