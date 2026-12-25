<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Profiles\AccountFields;
use App\Profiles\ProfileData;
use App\Spaces\Space;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountController
{
    public function login(Request $r)
    {
        if (is_string($r->input('username'))) {
            $r->merge(['username' => strtolower(trim($r->input('username')))]);
        }
        $credentials = $r->validate(['username' => ['required', 'string', 'regex:'.AccountFields::USERNAME_PATTERN], 'password' => 'required|string|max:255']);
        $r->validate(['remember' => 'sometimes|boolean']);
        abort_if(Auth::guard('web')->check(), 409);
        Auth::guard('web')->setRememberDuration(30 * 24 * 60);
        abort_unless(Auth::guard('web')->attempt($credentials + ['deleted_at' => null], $r->boolean('remember')), 401, 'Tên đăng nhập hoặc mật khẩu chưa đúng.');
        $r->session()->regenerate();
        $r->session()->put('account_session_version', (int) $r->user()->account_session_version);

        return $this->me($r);
    }

    public function logout(Request $r)
    {
        $key = $r->input('fingerprint');
        if (! is_string($key) || strlen($key) !== 64) {
            $key = $r->session()->get('push_device');
        }
        if ($key) {
            DB::table('push_subscriptions')->where('user_id', $r->user()->id)->where('fingerprint', $key)->delete();
        }
        Auth::guard('web')->logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return response()->noContent();
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        abort_if(count($request->except([...AccountFields::FIELDS, 'current_password'])) > 0, 422);
        $changed = DB::transaction(function () use ($user, $request) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $data = AccountFields::validate($request, $locked->id);
            $changed = (array_key_exists('email', $data) && $data['email'] !== $locked->email)
                || (array_key_exists('username', $data) && $data['username'] !== $locked->username);
            if ($changed) {
                $request->validate(['current_password' => 'required|string|max:255']);
                abort_unless(Hash::check($request->input('current_password'), $locked->password), 422);
            }
            $user->setRawAttributes($locked->getAttributes(), true);
            foreach ($data as $field => $value) {
                $user->$field = $value;
            }
            if (array_key_exists('email', $data) && $data['email'] !== $locked->email) {
                $user->email_verified_at = null;
            }
            if ($changed) {
                $user->remember_token = Str::random(60);
            }
            $user->save();
            if ($changed) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            return $changed;
        });
        if ($changed) {
            $request->session()->regenerate(true);
        }

        return $this->me($request);
    }

    public function password(Request $r)
    {
        $data = $r->validate(['current_password' => 'required|current_password:web', 'password' => 'required|string|min:12|max:72|confirmed|different:current_password']);
        $updated = DB::transaction(function () use ($r, $data) {
            $user = User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless(Hash::check($data['current_password'], $user->password), 422);
            $user->password = $data['password'];
            $user->remember_token = Str::random(60);
            $user->must_change_password = false;
            $user->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            return $user;
        }, 3);
        Auth::guard('web')->setUser($updated);
        $r->session()->regenerate(true);

        return response()->noContent();
    }

    public function me(Request $r)
    {
        $user = $r->user();
        $personal = ['type' => 'personal', 'id' => $user->id, 'name' => $user->name, 'role' => 'owner'];
        $spaces = collect([$personal]);
        $active = $personal;
        foreach (Space::cases() as $type) {
            $rows = $type->forUser($user);
            $spaces = $spaces->concat($rows);
            $selected = $rows->firstWhere('id', $user->{'active_'.$type->key()});
            if ($selected) {
                $active = $selected;
            }
        }

        return ['user' => ProfileData::owner($user) + ['color_theme' => $user->color_theme ?? 'jade'], 'spaces' => $spaces, 'active' => $active];
    }

    public function appearance(Request $request)
    {
        abort_if(count($request->except('color_theme')) > 0, 422);
        $data = $request->validate(['color_theme' => 'required|string|in:jade,blue,purple,rose,orange,brown']);
        DB::transaction(function () use ($request, $data) {
            DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first(['id']) ?? abort(404);
            DB::table('users')->where('id', $request->user()->id)->update(['color_theme' => $data['color_theme'], 'updated_at' => now()]);
        });

        return response()->noContent()->header('Cache-Control', 'private, no-store');
    }

    public function calendarBasis(Request $request)
    {
        abort_if(count($request->except('calendar_basis')) > 0, 422);
        $data = $request->validate(['calendar_basis' => 'required|string|in:solar-term,lunar-month']);
        $user = $request->user();
        $user->calendar_basis = $data['calendar_basis'];
        $user->save();

        return response()->noContent();
    }

    public function select(Request $r)
    {
        $data = $r->validate(['type' => ['required', Rule::in(['personal', 'household', 'family_group'])], 'id' => 'required|integer|min:1']);
        $user = $r->user();
        $type = Space::tryFrom($data['type']);
        if ($type) {
            $type->check($data['id']);
        } else {
            abort_unless($user->id === (int) $data['id'], 404);
        }
        foreach (Space::cases() as $space) {
            $user->{'active_'.$space->key()} = $space === $type ? $data['id'] : null;
        }
        $user->save();

        return $this->me($r);
    }
}
