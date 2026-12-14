<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Spaces\Space;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvitationController
{
    public function create(Request $r, Space $type, int $id)
    {
        return DB::transaction(function () use ($r, $type, $id) {
            $type->check($id, true);
            $data = $r->validate(['email' => 'required|email|max:255', 'role' => 'required|in:member,viewer']);
            $data['email'] = Str::lower($data['email']);
            $token = bin2hex(random_bytes(32));
            $invite = DB::table('invitations')->insertGetId($data + [$type->key() => $id, 'created_by' => auth()->id(), 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHours(48), 'created_at' => now(), 'updated_at' => now()]);
            $type->audit($id, 'invite:'.$data['role'], $invite);

            return response()->json(['id' => $invite, 'token' => $token], 201)->header('Cache-Control', 'no-store');
        });
    }

    public function revoke(Space $type, int $id, int $invite)
    {
        return DB::transaction(function () use ($type, $id, $invite) {
            $type->check($id, true);
            abort_unless(DB::table('invitations')->where($type->key(), $id)->where('id', $invite)->whereNull('used_at')->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]), 404);
            $type->audit($id, 'revoke', $invite);

            return response()->noContent();
        });
    }

    public function accept(Request $r)
    {
        $data = $r->validate(['token' => 'required|string|size:64', 'email' => 'required|email|max:255']);

        return DB::transaction(function () use ($r, $data) {
            $invite = DB::table('invitations')->where('token_hash', hash('sha256', $data['token']))->where('email', Str::lower($data['email']))->whereNull('used_at')->whereNull('revoked_at')->where('expires_at', '>', now())->lockForUpdate()->first();
            abort_unless($invite, 404);
            $type = $invite->household_id ? Space::Household : Space::Family;
            $id = $invite->{$type->key()};
            $user = $r->user();
            if (! $user) {
                abort_if(User::where('email', $invite->email)->exists(), 409, 'Hãy đăng nhập trước khi nhận lời mời.');
                $new = $r->validate(['name' => 'required|string|max:80', 'password' => 'required|string|min:12|max:72|confirmed']);
                $user = User::create(['name' => $new['name'], 'password' => $new['password'], 'email' => $invite->email]);
                Auth::guard('web')->login($user);
                $r->session()->regenerate();
            }
            abort_unless(Str::lower($user->email) === $invite->email, 404);
            abort_if($type->members()->where($type->key(), $id)->where('user_id', $user->id)->exists(), 409);
            $type->add($id, $user->id, $invite->role);
            DB::table('invitations')->where('id', $invite->id)->update(['used_at' => now(), 'updated_at' => now()]);
            $type->audit($id, 'accept', $invite->id);

            return response()->noContent();
        });
    }
}
