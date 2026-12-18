<?php

namespace App\Profiles;

use App\Models\User;
use App\Spaces\FamilyAdministration;
use Illuminate\Support\Facades\DB;

final class ManagedAccount
{
    public static function canManage(int $actor, string $actorRole, int $target, string $targetRole, bool $targetAdmin): bool
    {
        return in_array($actorRole, ['owner', 'member'], true) && $actor !== $target && $targetRole !== 'owner' && ($actorRole === 'owner' || ! $targetAdmin);
    }

    public static function lock(int $family, int $id, bool $allowDeleted = false): User
    {
        DB::table('family_groups')->where('id', $family)->lockForUpdate()->first(['id']) ?? abort(404);
        $role = FamilyAdministration::check($family);
        $target = DB::table('family_group_members')->where(['family_group_id' => $family, 'user_id' => $id])->lockForUpdate()->value('role');
        abort_unless($target, 404);
        abort_unless(self::canManage(auth()->id(), $role, $id, $target, FamilyAdministration::allowed($family, $id, $target)), 403);

        $user = User::whereKey($id)->lockForUpdate()->firstOrFail();
        abort_if(! $allowDeleted && $user->deleted_at !== null, 409, 'Tài khoản đã xóa mềm. Khôi phục trước khi quản lý.');
        return $user;
    }

    public static function revision(User $u): string
    {
        // Opaque concurrency token; never expose hashes, avatar paths or private identifiers.
        return hash_hmac('sha256', json_encode([$u->id, $u->only(AccountFields::FIELDS), $u->avatar_path, $u->password, $u->must_change_password, $u->deleted_at, $u->account_session_version], JSON_THROW_ON_ERROR), config('app.key'));
    }

    public static function checkRevision(User $u, string $revision): void
    {
        abort_unless(hash_equals(self::revision($u), $revision), 409, 'Tài khoản đã thay đổi. Tải lại trước khi sửa.');
    }
}
