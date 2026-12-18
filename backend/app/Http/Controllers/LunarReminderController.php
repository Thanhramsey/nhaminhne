<?php

namespace App\Http\Controllers;

use App\Reminders\LunarReminders;
use App\Reminders\PushStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class LunarReminderController
{
    public function __invoke(Request $r)
    {
        $user = auth()->id();
        return DB::transaction(function () use ($r, $user) {
            DB::table('users')->where('id', $user)->lockForUpdate()->first(['id']);
            $row = DB::table('lunar_reminder_settings')->where('user_id', $user)->lockForUpdate()->first();
            if (!$r->isMethodSafe()) {
                abort_if(count($r->except(['enabled', 'days_before', 'reminder_time', 'version'])) > 0, 422);
                $data = $r->validate(['enabled' => 'required|boolean', 'days_before' => 'required|integer|min:0|max:30', 'reminder_time' => 'required|date_format:H:i', 'version' => 'required|integer|min:0']);
                abort_if((int) $data['version'] !== (int) ($row->version ?? 0), 409, 'Thiết lập đã đổi trên thiết bị khác. Hãy tải lại.');
                $changed = !$row || (bool) $row->enabled !== $r->boolean('enabled') || (int) $row->days_before !== (int) $data['days_before'] || $row->reminder_time !== $data['reminder_time'];
                if ($changed) {
                    unset($data['version']);
                    $data['enabled'] = $r->boolean('enabled');
                    $data['version'] = ($row->version ?? 0) + 1;
                    $data['updated_at'] = now();
                    if ($row) DB::table('lunar_reminder_settings')->where('user_id', $user)->update($data);
                    else DB::table('lunar_reminder_settings')->insert($data + ['user_id' => $user, 'created_at' => now()]);
                    LunarReminders::clear($user);
                }
                LunarReminders::sync($user);
                $row = DB::table('lunar_reminder_settings')->where('user_id', $user)->first();
            }
            $push = PushStatus::read();
            return response()->json(['exists' => $row !== null, 'enabled' => $row ? (bool) $row->enabled : true, 'days_before' => (int) ($row->days_before ?? 3), 'reminder_time' => $row->reminder_time ?? '08:00', 'version' => (int) ($row->version ?? 0), 'push_ready' => $push['enabled'] && $push['schedulerActive']])->header('Cache-Control', 'private, no-store');
        }, 3);
    }
}
