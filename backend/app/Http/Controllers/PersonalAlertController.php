<?php

namespace App\Http\Controllers;

use App\Reminders\Birthdays;
use App\Reminders\PushStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PersonalAlertController
{
    public function __invoke(Request $request)
    {
        $user = (int) $request->user()->id;
        $ready = Schema::hasTable('personal_alert_settings');
        if (!$request->isMethodSafe()) {
            abort_unless($ready, 503);
            $input = $request->validate([
                'version' => 'required|integer|min:0',
                'birthday_days' => 'sometimes|nullable|integer|in:0,1,3,7',
                'football_minutes' => 'sometimes|nullable|integer|in:15,30',
                'clubs' => 'sometimes|array|list|max:50',
                'clubs.*' => 'array:id,name',
                'clubs.*.id' => 'required|integer|min:1|max:2147483647|distinct',
                'clubs.*.name' => 'required|string|max:100',
            ]);
            $version = (int) $input['version'];
            unset($input['version']);
            abort_unless($input, 422);
            if (isset($input['clubs'])) {
                $input['clubs'] = json_encode(array_map(static fn ($club) => [
                    'id' => (int) $club['id'], 'name' => $club['name'],
                ], $input['clubs']), JSON_THROW_ON_ERROR);
            }
            DB::transaction(function () use ($user, $version, $input) {
                abort_unless(DB::table('users')->where('id', $user)->whereNull('deleted_at')->lockForUpdate()->first(['id']), 403);
                $query = DB::table('personal_alert_settings')->where('user_id', $user);
                $current = $query->lockForUpdate()->first();
                abort_if((int) ($current->version ?? 0) !== $version, 409);
                $values = $input + ['version' => $version + 1, 'updated_at' => now()];
                if ($current) $query->update($values);
                else DB::table('personal_alert_settings')->insert($values + ['user_id' => $user, 'created_at' => now()]);
            });
        }

        $row = $ready ? DB::table('personal_alert_settings')->where('user_id', $user)->first() : null;
        $status = PushStatus::read();
        $data = [
            'ready' => $ready, 'version' => (int) ($row->version ?? 0),
            'clubs' => json_decode($row->clubs ?? '[]', true),
            'birthday_days' => $row->birthday_days ?? null,
            'football_minutes' => $row->football_minutes ?? null,
            'pushReady' => $status['enabled'] && $status['schedulerActive']
                && DB::table('push_subscriptions')->where('user_id', $user)->exists(),
        ];
        if ($request->boolean('birthdays')) $data['birthdays'] = array_values(Birthdays::upcoming($user));
        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
