<?php

namespace App\Reminders;

use Illuminate\Support\Facades\DB;

final class ChildNotices
{
    public static function create(int $child, int $record, int $actor): void
    {
        $share = DB::table('child_family_group_shares')->where('child_id', $child)->lockForUpdate()->first();
        if (!$share) return;
        if (!DB::table('family_group_members')->where(['family_group_id' => $share->family_group_id, 'user_id' => $share->owner_user_id])->exists()) return;
        $users = DB::table('family_group_members as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.family_group_id', $share->family_group_id)->where('u.id', '!=', $actor)->whereNull('u.deleted_at')->pluck('u.id');
        foreach ($users->chunk(100) as $chunk) {
            DB::table('child_record_notices')->insertOrIgnore($chunk->map(fn ($user) => ['child_record_id' => $record, 'family_group_id' => $share->family_group_id, 'user_id' => $user, 'created_at' => now(), 'updated_at' => now()])->all());
        }
    }

    private static function eligible()
    {
        return DB::table('child_record_notices as n')
            ->join('child_records as r', 'r.id', '=', 'n.child_record_id')
            ->join('child_profiles as p', 'p.id', '=', 'r.child_id')
            ->join('child_family_group_shares as s', fn ($j) => $j->on('s.child_id', '=', 'p.id')->on('s.family_group_id', '=', 'n.family_group_id')->on('s.owner_user_id', '=', 'p.owner_user_id'))
            ->join('family_group_members as m', fn ($j) => $j->on('m.family_group_id', '=', 'n.family_group_id')->on('m.user_id', '=', 'n.user_id'))
            ->join('family_group_members as owner', fn ($j) => $j->on('owner.family_group_id', '=', 's.family_group_id')->on('owner.user_id', '=', 's.owner_user_id'))
            ->join('users as recipient', 'recipient.id', '=', 'n.user_id')->whereNull('recipient.deleted_at')
            ->where('n.created_at', '>=', now()->subDays(30));
    }

    public static function visible(int $user)
    {
        return self::eligible()->where('n.user_id', $user);
    }

    public static function dispatch(Push $push): void
    {
        // Called only from the existing CLI batch; never from a request that saves a journal.
        $old = DB::table('child_record_notices')->where('created_at', '<', now()->subDays(30))->orderBy('id')->limit(100)->pluck('id');
        DB::table('child_record_notices')->whereIn('id', $old)->delete();
        if (!Push::enabled()) return;
        $pairs = self::eligible()->join('push_subscriptions as d', 'd.user_id', '=', 'n.user_id')->whereNull('n.read_at')->where('n.created_at', '>=', now()->subDay())->whereColumn('d.created_at', '<=', 'n.created_at')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('child_notice_deliveries')->whereColumn('child_record_notice_id', 'n.id')->whereColumn('push_subscription_id', 'd.id'))
            ->orderBy('n.id')->orderBy('d.id')->limit(100)->get(['n.id as notice', 'd.id as device']);
        foreach ($pairs as $pair) DB::table('child_notice_deliveries')->insertOrIgnore(['child_record_notice_id' => $pair->notice, 'push_subscription_id' => $pair->device, 'available_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $jobs = DB::table('child_notice_deliveries')->where('status', 'pending')->where('available_at', '<=', now())->orderBy('available_at')->orderBy('id')->limit(5)->get();
        foreach ($jobs as $job) {
            $row = DB::table('child_notice_deliveries')->where('id', $job->id);
            if (!(clone $row)->where('status', 'pending')->where('attempts', $job->attempts)->update(['status' => 'failed', 'attempts' => $job->attempts + 1, 'updated_at' => now()])) continue;
            $device = DB::table('push_subscriptions')->find($job->push_subscription_id);
            $notice = $device ? self::visible($device->user_id)->where('n.id', $job->child_record_notice_id)->whereNull('n.read_at')->where('n.created_at', '>=', now()->subDay())->first(['n.id']) : null;
            if (!$notice) continue;
            try { $code = $push->sendChild($device->encrypted_subscription, $notice->id); } catch (\Throwable) { $code = 0; }
            if (in_array($code, [404, 410], true)) {
                DB::table('push_subscriptions')->where('id', $device->id)->delete();
                continue;
            }
            $retry = (!$code || $code === 429 || $code >= 500) && $job->attempts < 2;
            $row->update(['status' => $retry ? 'pending' : ($code >= 200 && $code < 300 ? 'sent' : 'failed'), 'http_status' => $code ?: null, 'available_at' => now()->addMinutes(5 * 2 ** $job->attempts), 'updated_at' => now()]);
        }
    }
}
