<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Profiles\AvatarFile;
use App\Profiles\ManagedAccount;
use App\Spaces\Space;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class FamilyMemberAccountController
{
    private function confirmAdmin(Request $r): void
    {
        $data = $r->validate(['current_password' => 'required|string|max:255']);
        $actor = User::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
        abort_unless(Hash::check($data['current_password'], $actor->password), 422, 'Mật khẩu quản trị chưa đúng.');
    }

    public function profile(Request $r, int $family, int $user)
    {
        abort_if(count($r->except(['name', 'email', 'birth_on', 'gender', 'nickname', 'revision', 'current_password', 'avatar', 'clear_avatar'])) > 0, 422);
        $new = null;
        try {
            // Pre-authorize before reading/storing an uploaded file; repeat under lock when writing.
            DB::transaction(function () use ($r, $family, $user) {
                ManagedAccount::lock($family, $user);
                $this->confirmAdmin($r);
            });
            $data = $r->validate(['name' => 'required|string|max:80', 'email' => 'required|email|max:255', 'birth_on' => 'present|nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:'.now('Asia/Ho_Chi_Minh')->toDateString(), 'gender' => 'present|nullable|in:male,female,other,unspecified', 'nickname' => 'present|nullable|string|max:60', 'revision' => 'required|string|size:64', 'clear_avatar' => 'sometimes|boolean']);
            abort_if($r->hasFile('avatar') && $r->boolean('clear_avatar'), 422);
            if ($r->hasFile('avatar')) {
                $new = AvatarFile::store($r);
            }
            $old = DB::transaction(function () use ($r, $family, $user, $data, $new) {
                $target = ManagedAccount::lock($family, $user);
                $this->confirmAdmin($r);
                ManagedAccount::checkRevision($target, $data['revision']);
                $email = mb_strtolower($data['email']);
                $r->merge(['email' => $email]);
                $r->validate(['email' => [Rule::unique('users', 'email')->ignore($user)]]);
                $changed = $target->email !== $email;
                $old = ($new || $r->boolean('clear_avatar')) ? $target->avatar_path : null;
                $target->name = $data['name'];
                $target->email = $email;
                foreach (['birth_on', 'gender', 'nickname'] as $field) {
                    $target->$field = $data[$field];
                }
                if ($new || $r->boolean('clear_avatar')) {
                    $target->avatar_path = $new;
                }
                if ($changed) {
                    $target->email_verified_at = null;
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
