<?php

namespace App\Profiles;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ProfileData
{
    public static function owner(User $user): array
    {
        $data = $user->only('id', 'name', 'email', 'calendar_basis', 'birth_on', 'gender', 'nickname', 'must_change_password');
        $value = $user->national_id;
        $data['national_id_masked'] = $value ? '••••••••'.substr($value, -4) : null;
        $data['avatar_url'] = $user->avatar_path ? '/api/v1/me/avatar?v='.hash('sha256', $user->avatar_path) : null;

        return $data;
    }

    public static function people(iterable $rows, int $family): void
    {
        $list = collect($rows);
        $users = DB::table('users')->join('family_group_members as m', fn ($j) => $j->on('m.user_id', '=', 'users.id')->where('m.family_group_id', $family))
            ->leftJoin('profile_family_shares as s', fn ($j) => $j->on('s.user_id', '=', 'users.id')->where('s.family_group_id', $family))
            ->whereIn('users.id', $list->pluck('linked_user_id')->filter())
            ->get(['users.id', 'users.name', 'users.birth_on', 'users.gender', 'users.nickname', 'users.avatar_path', 's.show_birth', 's.show_gender', 's.show_nickname', 's.show_avatar'])->keyBy('id');
        foreach ($list as $row) {
            $u = $users->get($row->linked_user_id);
            $row->account_profile = $u ? [
                'user_id' => $u->id, 'name' => $u->name,
                'birth_on' => $u->show_birth ? $u->birth_on : null,
                'gender' => $u->show_gender ? $u->gender : null,
                'nickname' => $u->show_nickname ? $u->nickname : null,
                'avatar_url' => $u->show_avatar && $u->avatar_path ? '/api/v1/profile-avatars/'.$u->id.'?family='.$family.'&v='.hash('sha256', $u->avatar_path) : null,
            ] : null;
        }
    }
}
