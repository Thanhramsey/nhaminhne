<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ProfileMediaController
{
    public function avatar(Request $r, ?int $user = null)
    {
        if ($r->isMethodSafe()) {
            $id = $user ?? auth()->id();
            if ($id !== auth()->id()) {
                $family = $r->validate(['family' => 'required|integer|min:1'])['family'];
                abort_unless(DB::table('family_group_members')->where(['family_group_id' => $family, 'user_id' => auth()->id()])->exists(), 404);
                abort_unless(DB::table('family_group_members')->where(['family_group_id' => $family, 'user_id' => $id])->exists(), 404);
                abort_unless(DB::table('tool_records')->where(['family_group_id' => $family, 'module' => 'people', 'linked_user_id' => $id])->exists(), 404);
                abort_unless(DB::table('profile_family_shares')->where(['family_group_id' => $family, 'user_id' => $id, 'show_avatar' => true])->exists(), 404);
            }
            $path = DB::table('users')->where('id', $id)->value('avatar_path');
            abort_unless($path && Storage::disk('local')->exists($path), 404);

            return Storage::disk('local')->response($path, 'avatar.jpg', ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        }
        $new = null;
        if ($r->isMethod('post')) {
            $r->validate(['avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=2048,max_height=2048']);
            $image = @imagecreatefromstring(file_get_contents($r->file('avatar')->getRealPath()));
            abort_unless($image, 422);
            $w = imagesx($image);
            $h = imagesy($image);
            $ratio = min(1, 512 / max($w, $h));
            $output = imagecreatetruecolor(max(1, (int) round($w * $ratio)), max(1, (int) round($h * $ratio)));
            imagefill($output, 0, 0, imagecolorallocate($output, 255, 255, 255));
            imagecopyresampled($output, $image, 0, 0, 0, 0, imagesx($output), imagesy($output), $w, $h);
            ob_start();
            imagejpeg($output, null, 85);
            $bytes = ob_get_clean();
            imagedestroy($image);
            imagedestroy($output);
            $new = 'avatars/'.Str::uuid().'.jpg';
            abort_unless(Storage::disk('local')->put($new, $bytes), 503);
        }
        try {
            $old = DB::transaction(function () use ($new) {
                $user = User::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
                $old = $user->avatar_path;
                $user->avatar_path = $new;
                $user->save();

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

    public function sharing(Request $r)
    {
        if ($r->isMethodSafe()) {
            $rows = DB::table('family_group_members as m')->where('m.user_id', auth()->id())
                ->join('family_groups as f', 'f.id', '=', 'm.family_group_id')
                ->leftJoin('profile_family_shares as s', fn ($j) => $j->on('s.family_group_id', '=', 'm.family_group_id')->on('s.user_id', '=', 'm.user_id'))
                ->get(['m.family_group_id', 'f.name', 's.show_birth', 's.show_gender', 's.show_nickname', 's.show_avatar']);
            foreach ($rows as $row) {
                foreach (['birth', 'gender', 'nickname', 'avatar'] as $field) {
                    $row->{'show_'.$field} = (bool) $row->{'show_'.$field};
                }
            }

            return response()->json(['items' => $rows])->header('Cache-Control', 'private, no-store');
        }
        $data = $r->validate(['items' => 'required|array|list|max:100', 'items.*' => 'array:family_group_id,show_birth,show_gender,show_nickname,show_avatar', 'items.*.family_group_id' => 'required|integer|distinct|min:1', 'items.*.show_birth' => 'required|boolean', 'items.*.show_gender' => 'required|boolean', 'items.*.show_nickname' => 'required|boolean', 'items.*.show_avatar' => 'required|boolean']);
        DB::transaction(function () use ($data) {
            User::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
            $members = DB::table('family_group_members')->where('user_id', auth()->id())->lockForUpdate()->pluck('family_group_id')->all();
            foreach ($data['items'] as $item) {
                abort_unless(in_array((int) $item['family_group_id'], $members), 404);
            }
            DB::table('profile_family_shares')->where('user_id', auth()->id())->delete();
            foreach ($data['items'] as $item) {
                DB::table('profile_family_shares')->insert(['user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()] + $item);
            }
        }, 3);

        return response()->noContent()->header('Cache-Control', 'private, no-store');
    }
}
