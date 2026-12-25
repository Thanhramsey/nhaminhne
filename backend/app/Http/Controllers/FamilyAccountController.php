<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Profiles\AccountFields;
use App\Profiles\ManagedAccount;
use App\Spaces\FamilyAdministration as Admin;
use App\Spaces\Space;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class FamilyAccountController
{
    public function renameHousehold(Request $r, int $family, int $household)
    {
        $data = $r->validate(['name' => 'required|string|max:80', 'expected_name' => 'required|string|max:80']);

        return DB::transaction(function () use ($data, $family, $household) {
            DB::table('family_groups')->where('id', $family)->lockForUpdate()->first(['id']) ?? abort(404);
            Admin::check($family);
            $home = DB::table('households')->where('id', $household)->lockForUpdate()->first(['name']) ?? abort(404);
            Admin::household($family, $household);
            abort_unless($home->name === $data['expected_name'], 409, 'Tên hộ đã được thay đổi. Tải lại danh sách trước khi sửa.');
            DB::table('households')->where('id', $household)->update(['name' => $data['name'], 'updated_at' => now()]);
            Space::Family->audit($family, 'households.rename', $household);

            return response()->noContent();
        });
    }

    public function index(int $family)
    {
        return DB::transaction(function () use ($family) {
            Space::Family->check($family);
            $role = DB::table('family_group_members')->where(['family_group_id' => $family, 'user_id' => auth()->id()])->value('role');
            $admin = Admin::allowed($family, auth()->id(), $role);
            $owned = DB::table('household_members')->join('households', 'households.id', '=', 'household_id')->where('user_id', auth()->id())->where('role', 'owner')->get(['households.id', 'households.name']);
            $links = DB::table('family_account_households as l')->join('households as h', 'h.id', '=', 'l.household_id')->join('household_members as m', fn ($j) => $j->on('m.household_id', '=', 'l.household_id')->on('m.user_id', '=', 'l.approved_by'))->where('l.family_group_id', $family)->where('m.role', 'owner');
            if (! $admin) {
                $links->where('l.approved_by', auth()->id());
            }
            $households = $links->get(['h.id', 'h.name', 'l.approved_by']);
            $members = collect();
            if ($admin) {
                $admins = DB::table('family_account_admins')->where('family_group_id', $family)->pluck('user_id')->all();
                $members = DB::table('family_group_members as m')->join('users', 'users.id', '=', 'm.user_id')->where('m.family_group_id', $family)->orderBy('users.id')->get(['users.id', 'users.name', 'users.username', 'users.email', 'm.role']);
                $assignments = DB::table('household_members')->whereIn('household_id', $households->pluck('id'))->whereIn('user_id', $members->pluck('id'))->get(['user_id', 'household_id', 'role'])->groupBy('user_id');
                $profiles = User::whereIn('id', $members->pluck('id'))->get(['id', ...AccountFields::FIELDS, 'avatar_path', 'password', 'must_change_password', 'deleted_at', 'deleted_in_family_id', 'account_session_version'])->keyBy('id');
                foreach ($members as $m) {
                    $u = $profiles->get($m->id);
                    $m->account_admin = $m->role === 'owner' || ($m->role === 'member' && in_array($m->id, $admins));
                    $m->households = $assignments->get($m->id, collect())->values();
                    $m->can_manage = ManagedAccount::canManage(auth()->id(), $role, $m->id, $m->role, $m->account_admin);
                    $m->deleted = $u->deleted_at !== null;
                    $m->can_change_state = $m->can_manage && (! $m->deleted || (int) $u->deleted_in_family_id === $family);
                    $m->revision = $m->can_change_state ? ManagedAccount::revision($u) : null;
                    $m->can_manage = $m->can_manage && ! $m->deleted;
                    if ($m->can_manage) {
                        $u = $profiles->get($m->id);
                        foreach (['birth_on', 'gender', 'nickname', 'must_change_password', ...AccountFields::CONTACTS] as $field) {
                            $m->$field = $u->$field;
                        }
                        $m->revision = ManagedAccount::revision($u);
                        $m->avatar_url = $u->avatar_path ? '/api/v1/family-administration/'.$family.'/accounts/'.$m->id.'/avatar?v='.$m->revision : null;
                    }
                }
            }

            return response()->json(['can_admin' => $admin, 'is_owner' => $role === 'owner', 'owned_households' => $owned, 'households' => $households, 'members' => $members])->header('Cache-Control', 'private, no-store');
        });
    }

    public function grant(Request $r, int $family, int $user)
    {
        return DB::transaction(function () use ($r, $family, $user) {
            DB::table('family_groups')->where('id', $family)->lockForUpdate()->first(['id']) ?? abort(404);
            Space::Family->check($family, true);
            $enabled = $r->validate(['enabled' => 'required|boolean'])['enabled'];
            $role = DB::table('family_group_members')->where(['family_group_id' => $family, 'user_id' => $user])->lockForUpdate()->value('role');
            abort_unless($role, 404);
            abort_unless($role === 'member', 422, 'Chỉ cấp quyền admin cho thành viên, không đổi quyền chủ đại gia đình.');
            abort_unless(User::whereKey($user)->whereNull('deleted_at')->lockForUpdate()->exists(), 422, 'Khôi phục tài khoản trước khi thay đổi quyền admin.');
            DB::table('family_account_admins')->where(['family_group_id' => $family, 'user_id' => $user])->delete();
            if ($enabled) {
                DB::table('family_account_admins')->insert(['family_group_id' => $family, 'user_id' => $user, 'created_at' => now(), 'updated_at' => now()]);
            }
            Space::Family->audit($family, $enabled ? 'accounts.admin.grant' : 'accounts.admin.revoke', $user);

            return response()->noContent();
        }, 3);
    }

    public function approve(Request $r, int $family, int $household)
    {
        return DB::transaction(function () use ($r, $family, $household) {
            DB::table('family_groups')->where('id', $family)->lockForUpdate()->first(['id']) ?? abort(404);
            abort_unless(DB::table('family_group_members')->where(['family_group_id' => $family, 'user_id' => auth()->id()])->lockForUpdate()->exists(), 404);
            DB::table('households')->where('id', $household)->lockForUpdate()->first(['id']) ?? abort(404);
            Space::Household->check($household, true);
            $enabled = $r->validate(['enabled' => 'required|boolean'])['enabled'];
            DB::table('family_account_households')->where(['family_group_id' => $family, 'household_id' => $household])->delete();
            if ($enabled) {
                DB::table('family_account_households')->insert(['family_group_id' => $family, 'household_id' => $household, 'approved_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            }
            Space::Family->audit($family, $enabled ? 'accounts.household.approve' : 'accounts.household.revoke', $household);

            return response()->noContent();
        }, 3);
    }

    public function create(Request $r, int $family)
    {
        return DB::transaction(function () use ($r, $family) {
            DB::table('family_groups')->where('id', $family)->lockForUpdate()->first(['id']) ?? abort(404);
            Admin::check($family);
            $data = $r->validate(['password' => 'required|string|min:12|max:72|confirmed', 'family_role' => 'required|in:member,viewer', 'household_id' => 'nullable|integer|min:1', 'household_role' => 'required|in:member,viewer', 'new_household_name' => 'nullable|string|max:80']);
            $household = $data['household_id'] ?? null;
            $newHome = $data['new_household_name'] ?? null;
            abort_if($household && $newHome, 422);
            if ($household) {
                DB::table('households')->where('id', $household)->lockForUpdate()->first(['id']) ?? abort(404);
                Admin::household($family, $household);
            }
            $profile = AccountFields::validate($r, null, true);
            $user = new User;
            foreach ($profile as $field => $value) {
                $user->$field = $value;
            }
            $user->password = $data['password'];
            $user->save();
            $user->must_change_password = true;
            $user->active_family_group_id = $family;
            $user->save();
            Space::Family->add($family, $user->id, $data['family_role']);
            if ($newHome) {
                $household = DB::table('households')->insertGetId(['name' => $newHome, 'created_at' => now(), 'updated_at' => now()]);
                Space::Household->add($household, $user->id, 'owner');
                DB::table('family_account_households')->insert(['family_group_id' => $family, 'household_id' => $household, 'approved_by' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
            } elseif ($household) {
                Space::Household->add($household, $user->id, $data['household_role']);
            }
            Space::Family->audit($family, 'accounts.create', $user->id);

            return response()->json(['id' => $user->id], 201)->header('Cache-Control', 'private, no-store');
        }, 3);
    }

    public function assign(Request $r, int $family)
    {
        return DB::transaction(function () use ($r, $family) {
            DB::table('family_groups')->where('id', $family)->lockForUpdate()->first(['id']) ?? abort(404);
            Admin::check($family);
            $data = $r->validate(['user_id' => 'required|integer|min:1', 'household_id' => 'required|integer|min:1', 'role' => 'required|in:member,viewer']);
            abort_if((int) $data['user_id'] === (int) auth()->id(), 403, 'Không tự gán quyền vào hộ khác.');
            abort_unless(DB::table('family_group_members')->where(['family_group_id' => $family, 'user_id' => $data['user_id']])->lockForUpdate()->exists(), 404);
            abort_unless(User::whereKey($data['user_id'])->whereNull('deleted_at')->lockForUpdate()->exists(), 422, 'Khôi phục tài khoản trước khi gán hộ.');
            DB::table('households')->where('id', $data['household_id'])->lockForUpdate()->first(['id']) ?? abort(404);
            Admin::household($family, $data['household_id']);
            abort_if(DB::table('household_members')->where(['household_id' => $data['household_id'], 'user_id' => $data['user_id']])->exists(), 409, 'Thành viên đã thuộc hộ; không ghi đè quyền hiện có.');
            Space::Household->add($data['household_id'], $data['user_id'], $data['role']);
            Space::Family->audit($family, 'accounts.assign', $data['user_id']);

            return response()->noContent();
        }, 3);
    }
}
