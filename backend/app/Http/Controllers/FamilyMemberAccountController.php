<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Profiles\AccountFields;
use App\Profiles\AvatarFile;
use App\Profiles\ManagedAccount;
use App\Spaces\Space;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class FamilyMemberAccountController
{
    public function state(Request $r, int $family, int $user)
    {
        abort_if(count($r->except(['revision', 'current_password', 'confirm_name', 'deleted'])) > 0, 422);
        $data = $r->validate(['revision' => 'required|string|size:64', 'confirm_name' => 'required|string|max:80', 'deleted' => 'required|boolean']);
        return DB::transaction(function () use ($r, $family, $user, $data) {
            $target = ManagedAccount::lock($family, $user, true);
            $this->confirmAdmin($r);
            ManagedAccount::checkRevision($target, $data['revision']);
            abort_unless(hash_equals($target->name, $data['confirm_name']), 422, 'Tên xác nhận chưa đúng.');
            $deleted = $r->boolean('deleted');
            abort_if(($target->deleted_at !== null) === $deleted, 409, 'Trạng thái tài khoản đã thay đổi. Hãy tải lại.');
            if ($deleted) {
                abort_if(DB::table('family_group_members')->where('user_id', $user)->where('role', 'owner')->exists(), 422, 'Cần chuyển quyền chủ đại gia đình trước khi xóa mềm tài khoản.');
            } else {
                abort_unless((int) $target->deleted_in_family_id === $family, 403, 'Khôi phục tại đại gia đình đã xóa mềm tài khoản này.');
            }
            $target->deleted_at = $deleted ? now() : null;
            $target->deleted_in_family_id = $deleted ? $family : null;
            $target->account_session_version = (int) $target->account_session_version + 1;
            $target->remember_token = Str::random(60);
            $target->save();
            DB::table('sessions')->where('user_id', $user)->delete();
            DB::table('push_subscriptions')->where('user_id', $user)->delete();
            Space::Family->audit($family, $deleted ? 'accounts.soft_delete' : 'accounts.restore', $user);
            return response()->noContent()->header('Cache-Control', 'private, no-store');
        }, 3);
    }

    private function confirmAdmin(Request $r): void
    {
        $data = $r->validate(['current_password' => 'required|string|max:255']);
        $actor = User::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
        abort_unless($actor->deleted_at === null && (int) $r->session()->get('account_session_version', 0) === (int) $actor->account_session_version, 401);
        abort_unless(Hash::check($data['current_password'], $actor->password), 422, 'Mật khẩu quản trị chưa đúng.');
    }

    public function profile(Request $r, int $family, int $user)
    {
        abort_if(count($r->except([...AccountFields::FIELDS, 'revision', 'current_password', 'avatar', 'clear_avatar'])) > 0, 422);
        $new = null;
        try {
            // Pre-authorize before reading/storing an uploaded file; repeat under lock when writing.
            DB::transaction(function () use ($r, $family, $user) {
                ManagedAccount::lock($family, $user);
                $this->confirmAdmin($r);
            });
            $data = $r->validate(['revision' => 'required|string|size:64', 'clear_avatar' => 'sometimes|boolean']);
            AccountFields::validate($r, $user);
            abort_if($r->hasFile('avatar') && $r->boolean('clear_avatar'), 422);
            if ($r->hasFile('avatar')) {
                $new = AvatarFile::store($r);
            }
            $old = DB::transaction(function () use ($r, $family, $user, $data, $new) {
                $target = ManagedAccount::lock($family, $user);
                $this->confirmAdmin($r);
                ManagedAccount::checkRevision($target, $data['revision']);
                $profile = AccountFields::validate($r, $user);
                $changed = (array_key_exists('email', $profile) && $target->email !== $profile['email'])
                    || (array_key_exists('username', $profile) && $target->username !== $profile['username']);
                $emailChanged = array_key_exists('email', $profile) && $target->email !== $profile['email'];
                $old = ($new || $r->boolean('clear_avatar')) ? $target->avatar_path : null;
                foreach ($profile as $field => $value) {
                    $target->$field = $value;
                }
                if ($new || $r->boolean('clear_avatar')) {
                    $target->avatar_path = $new;
                }
                if ($changed) {
                    if ($emailChanged) {
                        $target->email_verified_at = null;
                    }
                    $target->remember_token = Str::random(60);
                }
                $target->save();
                if ($changed) {
                    DB::table('sessions')->where('user_id', $user)->delete();
                }
                Space::Family->audit($family, 'accounts.profile.update', $user);

                return $old;
            }, 3);
        } catch (\Throwable $e) {
            if ($new) {
                Storage::disk('local')->delete($new);
            }
            throw $e;
        }
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return response()->noContent()->header('Cache-Control', 'private, no-store');
    }

    public function resetPassword(Request $r, int $family, int $user)
    {
        abort_if(count($r->except(['revision', 'current_password', 'password', 'password_confirmation', 'confirm_name'])) > 0, 422);

        return DB::transaction(function () use ($r, $family, $user) {
            $target = ManagedAccount::lock($family, $user);
            $this->confirmAdmin($r);
            $data = $r->validate(['revision' => 'required|string|size:64', 'password' => 'required|string|min:12|max:72|confirmed', 'confirm_name' => 'required|string|max:80']);
            ManagedAccount::checkRevision($target, $data['revision']);
            abort_unless(hash_equals($target->name, $data['confirm_name']), 422, 'Tên xác nhận chưa đúng.');
            abort_if(Hash::check($data['password'], $target->password), 422, 'Dùng mật khẩu tạm khác mật khẩu hiện có.');
            $target->password = $data['password'];
            $target->remember_token = Str::random(60);
            $target->must_change_password = true;
            $target->save();
            DB::table('sessions')->where('user_id', $user)->delete();
            Space::Family->audit($family, 'accounts.password.reset', $user);

            return response()->noContent()->header('Cache-Control', 'private, no-store');
        }, 3);
    }

    public function avatar(int $family, int $user)
    {
        return DB::transaction(function () use ($family, $user) {
            $target = ManagedAccount::lock($family, $user);
            abort_unless($target->avatar_path && Storage::disk('local')->exists($target->avatar_path), 404);

            return Storage::disk('local')->response($target->avatar_path, 'avatar.jpg', ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        });
    }
}
