<?php

namespace App\Reminders;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class Batch
{
    public function __construct(private Inbox $inbox, private Push $push) {}

    public function run(): void
    {
        if (! config('reminders.automation')) {
            return;
        }
        Cache::lock('reminders:batch', 240)->get(function () {
            $users = DB::table('users')->whereNull('deleted_at')->where('id', '>', Cache::get('reminders:user', 0))->orderBy('id')->limit(10)->pluck('id');
            foreach ($users as $user) {
                LunarReminders::sync((int) $user);
                $cursor = 'reminders:events:'.$user;
                $ids = Inbox::candidates($user)->where('id', '>', Cache::get($cursor, 0))->orderBy('id')->limit(25)->pluck('id');
                foreach ($ids as $id) {
                    $this->inbox->sync($user, $id);
                }
                Cache::put($cursor, $ids->count() === 25 ? $ids->last() : 0, 86400);
            }
            Cache::put('reminders:user', $users->count() === 10 ? $users->last() : 0, 86400);
            $old = DB::table('inbox_items')->where('due_on', '<', Inbox::today()->subDays(29)->toDateString())->limit(200)->pluck('id');
            DB::table('inbox_items')->whereIn('id', $old)->delete();
            ChildNotices::dispatch($this->push);
            if (! Push::enabled()) {
                Cache::put('reminders:last_run', now()->timestamp, 86400);
                return;
            }
            $pairs = DB::table('inbox_items as i')->join('events as e', 'e.id', '=', 'i.event_id')->join('push_subscriptions as s', 's.user_id', '=', 'i.user_id')->whereNull('i.read_at')->where('i.due_on', Inbox::today()->toDateString())->where('e.reminder_time', '<=', now('Asia/Ho_Chi_Minh')->format('H:i'))->whereNotExists(function ($q) {
                $q->from('notification_deliveries')->whereColumn('inbox_item_id', 'i.id')->whereColumn('push_subscription_id', 's.id');
            })->limit(100)->get(['i.id as item', 's.id as device']);
            foreach ($pairs as $pair) {
                DB::table('notification_deliveries')->insertOrIgnore(['inbox_item_id' => $pair->item, 'push_subscription_id' => $pair->device, 'available_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            }
            $jobs = DB::table('notification_deliveries')->where('status', 'pending')->where('available_at', '<=', now())->orderBy('available_at')->orderBy('id')->limit(5)->get();
            foreach ($jobs as $job) {
                $this->deliver($job);
            }
            PersonalAlerts::dispatch($this->push);
            Cache::put('reminders:last_run', now()->timestamp, 86400);
        });
    }

    private function deliver(object $job): void
    {
        $row = DB::table('notification_deliveries')->where('id', $job->id);
        // Claim before I/O. An interrupted send stays failed for review.
        if (! (clone $row)->where('status', 'pending')->where('attempts', $job->attempts)->update(['status' => 'failed', 'attempts' => $job->attempts + 1, 'updated_at' => now()])) {
            return;
        }
        $device = DB::table('push_subscriptions')->find($job->push_subscription_id);
        $item = $device ? Inbox::entries($device->user_id)->where('id', $job->inbox_item_id)->whereNull('read_at')->where('due_on', Inbox::today()->toDateString())->first() : null;
        if (!$device || !$item || !DB::table('users')->where('id', $device->user_id)->whereNull('deleted_at')->exists()) return;
        $event = Inbox::visible($device->user_id)->where('id', $item->event_id)->first();
        $state = DB::table('reminder_states')->where(['event_id' => $item->event_id, 'user_id' => $device->user_id, 'occurrence' => $item->occurrence])->first();
        if (!$event || $event->lead_days === null || $state?->done || ($state?->snooze_until && $state->snooze_until > $item->due_on)) return;
        if (now('Asia/Ho_Chi_Minh')->format('H:i') < $event->reminder_time) {
            $row->update(['status' => 'pending', 'attempts' => $job->attempts, 'available_at' => now()->addMinutes(5), 'updated_at' => now()]);
            return;
        }
        try {
            $lunar = DB::table('lunar_reminder_events')->where(['event_id' => $item->event_id, 'user_id' => $device->user_id])->exists();
            $code = $lunar ? $this->push->sendLunar($device->encrypted_subscription, $job->inbox_item_id) : $this->push->send($device->encrypted_subscription, $job->inbox_item_id);
        } catch (\Throwable) {
            $code = 0;
        }
        if (in_array($code, [404, 410], true)) {
            DB::table('push_subscriptions')->where('id', $device->id)->delete();

            return;
        }
        $retry = (! $code || $code === 429 || $code >= 500) && $job->attempts < 2;
        $row->update(['status' => $retry ? 'pending' : ($code >= 200 && $code < 300 ? 'sent' : 'failed'), 'http_status' => $code ?: null, 'available_at' => now()->addMinutes(5 * 2 ** $job->attempts), 'updated_at' => now()]);
    }
}
