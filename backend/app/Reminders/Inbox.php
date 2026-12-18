<?php

namespace App\Reminders;

use App\Calendar\Recurrence;
use Carbon\CarbonImmutable as Day;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class Inbox
{
    public function __construct(private Recurrence $calendar) {}

    // All calendar arithmetic uses UTC midnight as a civil date, never a local instant.
    public static function today(): Day
    {
        return Day::parse(now('Asia/Ho_Chi_Minh')->toDateString(), 'UTC');
    }

    public static function visible(int $user): Builder
    {
        return DB::table('events')->where(function ($query) use ($user) {
            $query->where('owner_user_id', $user);
            foreach (['household', 'family_group'] as $type) {
                $query->orWhereIn($type.'_id', DB::table($type.'_members')->select($type.'_id')->where('user_id', $user));
            }
        });
    }

    public static function candidates(int $user): Builder
    {
        $today = self::today();

        return self::visible($user)->whereNotNull('lead_days')->where('starts_on', '<=', $today->addDays(30)->toDateString())->where(function ($q) use ($today) {
            $q->where('recurrence', '!=', 'once')->orWhere('starts_on', '>=', $today->subDays(37)->toDateString());
        });
    }

    public function sync(int $user, int $event): void
    {
        DB::transaction(function () use ($user, $event) {
            $row = self::visible($user)->where('id', $event)->lockForUpdate()->first();
            if (! $row || $row->lead_days === null) {
                return;
            }
            $today = self::today();
            $start = $today->subDays(7);
            $states = DB::table('reminder_states')->where('user_id', $user)->where('event_id', $event)->whereBetween('occurrence', [$start->subDays(30)->toDateString(), $today->addDays(30)->toDateString()])->get()->keyBy('occurrence');
            $repeat = (int) ($row->reminder_repeat_days ?? 0);
            $from = $repeat > 0 || !$states->isEmpty() ? $start->subDays(30) : $start->addDays($row->lead_days);
            $from = $from->max(Day::parse('2000-01-01', 'UTC'));
            $end = $today->addDays($row->lead_days + 31)->min(Day::parse('2099-12-31', 'UTC'));
            $dates = iterator_to_array($this->calendar->dates($row, $from, $end), false);
            $items = [];
            foreach ($dates as $index => $date) {
                $occurrence = $date->toDateString();
                $state = $states->get($occurrence);
                if ($state?->done) continue;
                $base = Day::parse($state?->snooze_until ?? $date->subDays($row->lead_days)->toDateString(), 'UTC');
                $dueDates = [$base];
                // At most one extra reminder per occurrence/day, through seven days after
                // the occurrence and never overlapping the next recurrence.
                if ($repeat > 0 && $today > $base && $today <= $date->addDays(7)
                    && (!isset($dates[$index + 1]) || $today < $dates[$index + 1]->subDays($row->lead_days))
                    && (int) $base->diffInDays($today) % $repeat === 0) $dueDates[] = $today;
                foreach ($dueDates as $dueDate) {
                    $due = $dueDate->toDateString();
                    if ($due < $start->toDateString() || $due > $today->toDateString()) continue;
                    if ($due === $today->toDateString() && now('Asia/Ho_Chi_Minh')->format('H:i') < ($row->reminder_time ?? '08:00')) continue;
                    $items[] = ['event_id' => $event, 'user_id' => $user, 'occurrence' => $occurrence, 'due_on' => $due, 'created_at' => now(), 'updated_at' => now()];
                }
            }
            if ($items) {
                DB::table('inbox_items')->insertOrIgnore($items);
            }
        });
    }

    public static function entries(int $user): Builder
    {
        return DB::table('inbox_items')->where('user_id', $user)->whereIn('event_id', self::visible($user)->select('id'));
    }
}
