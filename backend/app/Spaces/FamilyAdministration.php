<?php

namespace App\Spaces;

use Illuminate\Support\Facades\DB;

final class FamilyAdministration
{
    public static function allowed(int $family, int $user, string $role): bool
    {
        return $role === 'owner' || ($role === 'member' && DB::table('family_account_admins')->where(['family_group_id' => $family, 'user_id' => $user])->exists());
    }

    public static function check(int $family): string
    {
        $role = DB::table('family_group_members')->where(['family_group_id' => $family, 'user_id' => auth()->id()])->lockForUpdate()->value('role');
        abort_unless($role, 404);
        abort_unless(self::allowed($family, auth()->id(), $role), 403);

        return $role;
    }

    public static function household(int $family, int $household): void
    {
        $link = DB::table('family_account_households as l')->join('household_members as m', fn ($j) => $j->on('m.household_id', '=', 'l.household_id')->on('m.user_id', '=', 'l.approved_by'))
            ->where('l.family_group_id', $family)->where('l.household_id', $household)->where('m.role', 'owner')->lockForUpdate()->first();
        abort_unless($link, 404);
    }
}
