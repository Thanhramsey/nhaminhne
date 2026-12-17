<?php

namespace App\Http\Controllers;

use App\Models\User;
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
        $credentials = $r->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:255']);
        abort_if(Auth::guard('web')->check(), 409);
        abort_unless(Auth::guard('web')->attempt($credentials), 401, 'Email hoặc mật khẩu chưa đúng.');
        $r->session()->regenerate();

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
        abort_if(count($request->except(['name', 'email', 'current_password', 'birth_on', 'gender', 'nickname', 'national_id', 'clear_national_id'])) > 0, 422);
        $data = $request->validate(['name' => 'required|string|max:80', 'email' => 'required|string|email|max:255', 'birth_on' => 'sometimes|nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:'.now('Asia/Ho_Chi_Minh')->toDateString(), 'gender' => 'sometimes|nullable|in:male,female,other,unspecified', 'nickname' => 'sometimes|nullable|string|max:60']);
        $identity = $request->validate(['national_id' => ['sometimes', 'nullable', 'string', 'regex:/\\A[0-9]{12}\\z/'], 'clear_national_id' => 'sometimes|boolean']);
        $idChanged = ! empty($identity['national_id']) || ! empty($identity['clear_national_id']);
        if ($idChanged) {
            abort_if(! empty($identity['national_id']) && ! empty($identity['clear_national_id']), 422);
            $request->validate(['current_password' => 'required|current_password:web']);
        }
        $data['email'] = strtolower($data['email']);
        $changed = $data['email'] !== strtolower($user->email);
        if ($changed) {
            $request->validate(['current_password' => 'required|string|current_password:web']);
            $request->merge(['email' => $data['email']]);
            $request->validate(['email' => [Rule::unique('users', 'email')->ignore($user->id)]]);
            $user->email_verified_at = null;
        } else {
            $data['email'] = $user->email;
        }
        $changed = DB::transaction(function () use ($user, $data, $identity, $idChanged, $request) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $changed = strtolower($data['email']) !== strtolower($locked->email);
            if ($changed || $idChanged) {
                abort_unless(Hash::check((string) $request->input('current_password'), $locked->password), 422);
            }
            $user->setRawAttributes($locked->getAttributes(), true);
            if ($changed) {
                $user->email_verified_at = null;
            }
            $user->fill(array_intersect_key($data, array_flip(['name', 'email'])));
            foreach (['birth_on', 'gender', 'nickname'] as $field) {
                if (array_key_exists($field, $data)) {
                    $user->$field = $data[$field];
                }
            }
            if ($idChanged) {
                $user->national_id = ! empty($identity['clear_national_id']) ? null : $identity['national_id'];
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

        return ['user' => ProfileData::owner($user), 'spaces' => $spaces, 'active' => $active];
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
