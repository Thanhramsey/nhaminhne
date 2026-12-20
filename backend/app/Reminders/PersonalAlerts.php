<?php

namespace App\Reminders;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PersonalAlerts
{
    public static function dispatch(Push $push): void
    {
        if (!Push::enabled() || !Schema::hasTable('personal_alert_settings')) return;
        $preferences = DB::table('personal_alert_settings as a')
            ->join('users as u', 'u.id', '=', 'a.user_id')->whereNull('u.deleted_at')
            ->where(fn ($q) => $q->whereNotNull('a.football_minutes')->orWhereNotNull('a.birthday_days'))
            ->whereExists(fn ($q) => $q->from('push_subscriptions as d')->whereColumn('d.user_id', 'a.user_id'))
            ->get(['a.*']);
        $fixtures = null;
        $budget = 12;
        foreach ($preferences as $pref) {
            $user = (int) $pref->user_id;
            $devices = DB::table('push_subscriptions')->where('user_id', $user)->get();
            $due = [];
            if ($pref->birthday_days !== null && now('Asia/Ho_Chi_Minh')->hour >= 8) {
                foreach (Birthdays::upcoming($user) as $key => $b) {
                    if (!in_array($b['days'], [0, (int) $pref->birthday_days], true)) continue;
                    $due[] = ['birthday', $key.'-'.$b['days'], static function () use ($key, $user, $b) {
                        $item = Birthdays::upcoming($user)[$key] ?? null;
                        if (!$item || $item['days'] !== $b['days']) return null;
                        return [
                            'title' => 'Sinh nhật · '.$item['name'],
                            'body' => ($item['days'] ? 'Còn '.$item['days'].' ngày' : 'Hôm nay').' · '.implode('/', array_reverse(explode('-', $item['date']))),
                            'ttl' => 1800,
                        ];
                    }];
                }
            }

            $ids = array_column(json_decode($pref->clubs ?? '[]', true), 'id');
            if ($pref->football_minutes && $ids) {
                $fixtures ??= self::fixtures();
                foreach ($fixtures as $match) {
                    $left = $match['kickoff'] - now()->timestamp;
                    if ($left <= 0 || $left > $pref->football_minutes * 60) continue;
                    if (!in_array($match['homeId'], $ids, true) && !in_array($match['awayId'], $ids, true)) continue;
                    $key = implode('-', [$match['league'], $match['homeId'], $match['awayId'], $match['kickoff']]);
                    $due[] = ['football', $key, static function () use ($match) {
                        $seconds = $match['kickoff'] - now()->timestamp;
                        if ($seconds <= 0) return null;
                        return [
                            'title' => $match['home'].' – '.$match['away'],
                            'body' => $match['league'].' · '.$match['time'].' ngày '.$match['date'].' (giờ Việt Nam)',
                            'ttl' => min(1800, $seconds),
                        ];
                    }];
                }
            }

            foreach ($due as [$kind, $key, $message]) {
                foreach ($devices as $device) {
                    $tag = 'personal:'.hash('sha256', $device->id.'-'.$kind.'-'.$key);
                    if (!Cache::add($tag, true, 86400)) continue;
                    try {
                        $code = $push->personal($device, $kind, $tag, static function () use ($user, $pref, $message) {
                            if (!DB::table('personal_alert_settings')->where('user_id', $user)->where('version', $pref->version)->exists()) {
                                throw new \RuntimeException();
                            }
                            return $message();
                        });
                    } catch (\Throwable) {
                        $code = 0;
                    }
                    if (in_array($code, [404, 410], true)) {
                        DB::table('push_subscriptions')->where('id', $device->id)->where('user_id', $user)->delete();
                    } elseif (!$code || $code === 429 || $code >= 500) {
                        $attempts = (int) Cache::get($tag.':attempts', 0) + 1;
                        Cache::put($tag.':attempts', $attempts, 86400);
                        if ($attempts < 3) Cache::forget($tag);
                    }
                    if (--$budget === 0) return;
                }
            }
        }
    }

    private static function fixtures(): array
    {
        $feed = new FootballFeed();
        $items = [];
        foreach (['epl' => 'Ngoại hạng Anh', 'ucl' => 'Cúp C1', 'vleague' => 'V.League'] as $league => $title) {
            try {
                foreach ($feed->get($league, 'fixtures')['items'] as $game) {
                    $items[] = $game + ['league' => $title];
                }
            } catch (\Throwable) {
                // A single upstream outage must not prevent reminders for other leagues.
                continue;
            }
        }
        return $items;
    }
}
