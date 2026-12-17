<?php

namespace App\Reminders;

use Illuminate\Support\Facades\Cache;

final class PushStatus
{
    public static function read(): array
    {
        $last = Cache::get('reminders:last_run');

        return [
            'configured' => (bool) (config('reminders.public') && config('reminders.private') && config('reminders.subject')),
            'enabled' => Push::enabled(),
            'automationEnabled' => (bool) config('reminders.automation'),
            'schedulerActive' => is_numeric($last) && (int) $last >= now()->subMinutes(15)->timestamp,
            'sendHour' => (int) config('reminders.send_hour', 8),
        ];
    }
}
