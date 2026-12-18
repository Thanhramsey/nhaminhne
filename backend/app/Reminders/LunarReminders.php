<?php

namespace App\Reminders;

use App\Calendar\Recurrence;
use Carbon\CarbonImmutable as Day;
use Illuminate\Support\Facades\DB;

final class LunarReminders
{
    public static function eventIds(int $user)
    {
        return DB::table('lunar_reminder_events')->where('user_id', $user)->select('event_id');
    }

    public static function clear(int $user): void
    {
        DB::table('events')->where('owner_user_id', $user)->whereIn('id', self::eventIds($user))->delete();
    }

    public static function sync(int $user): void
    {
        DB::transaction(function () use ($user) {
            $account = DB::table('users')->where('id', $user)->lockForUpdate()->first(['id', 'deleted_at']);
            if (!$account || $account->deleted_at !== null) return;
            $settings = DB::table('lunar_reminder_settings')->where('user_id', $user)->lockForUpdate()->first();
            if (!$settings || !$settings->enabled) return;
            $today = Inbox::today();
            if ($today->toDateString() < '2000-01-01' || $today->toDateString() > '2099-12-31') return;
            $old = DB::table('lunar_reminder_events')->where('user_id', $user)->where('occurrence', '<', $today->subDays(30)->toDateString())->pluck('event_id');
            DB::table('events')->where('owner_user_id', $user)->whereIn('id', $old)->delete();
            $end = $today->addDays(60)->min(Day::parse('2099-12-31', 'UTC'));
            $known = DB::table('lunar_reminder_events')->where('user_id', $user)->pluck('occurrence')->all();
            $calendar = app(Recurrence::class);
            for ($day = $today; $day <= $end; $day = $day->addDay()) {
                $date = $day->toDateString();
                if (in_array($date, $known, true)) continue;
                $lunar = $calendar->lunar($day);
                if (!in_array($lunar['day'], [1, 15], true)) continue;
                $label = ($lunar['day'] === 1 ? 'Mùng 1' : 'Rằm').' tháng '.$lunar['month'].($lunar['leap'] ? ' nhuận' : '').' · Chuẩn bị đồ thắp hương';
                $event = DB::table('events')->insertGetId(['owner_user_id' => $user, 'created_by' => $user, 'title' => $label, 'starts_on' => $date, 'recurrence' => 'once', 'leap_policy' => 'regular', 'missing_policy' => 'last', 'lead_days' => $settings->days_before, 'reminder_time' => $settings->reminder_time, 'reminder_repeat_days' => 0, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('lunar_reminder_events')->insert(['user_id' => $user, 'occurrence' => $date, 'event_id' => $event]);
            }
        }, 3);
    }
}
