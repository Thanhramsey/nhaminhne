<?php

namespace App\Calendar;

use Carbon\CarbonImmutable as Day;

final class Recurrence
{
    private array $months;

    public function __construct()
    {
        $this->months = json_decode(file_get_contents(resource_path('lunar-months.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    // Civil dates at UTC midnight, independent of the PHP host timezone.
    public function lunar(Day $day): array
    {
        $serial = intdiv($day->timestamp, 86400);
        $lo = 0;
        $hi = count($this->months);
        while ($lo + 1 < $hi) {
            $mid = intdiv($lo + $hi, 2);
            if ($this->months[$mid][0] <= $serial) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        [$first,$month,$leap,$length] = $this->months[$lo];

        return ['day' => $serial - $first + 1, 'month' => $month, 'leap' => $leap, 'length' => $length];
    }

    public function dates(object $event, Day $from, Day $to): \Generator
    {
        $start = Day::parse($event->starts_on, 'UTC');
        $anchor = $this->lunar($start);
        for ($day = $from->max($start); $day <= $to; $day = $day->addDay()) {
            $last = $event->missing_policy === 'last';
            $sameDay = $day->day === ($last ? min($start->day, $day->daysInMonth) : $start->day);
            $matches = match ($event->recurrence) {
                'once' => $day->equalTo($start),
                'daily' => true,
                'weekly' => $day->dayOfWeek === $start->dayOfWeek,
                'monthly' => $sameDay,
                'yearly' => $sameDay && $day->month === $start->month,
                'lunar' => $this->matchesLunar($anchor, $this->lunar($day), $event->leap_policy, $last)
            };
            if ($matches) {
                yield $day;
            }
            if ($event->recurrence === 'once') {
                break;
            }
        }
    }

    private function matchesLunar(array $anchor, array $day, string $policy, bool $last): bool
    {
        return $day['month'] === $anchor['month']
        && ($policy === 'both' || $day['leap'] === ($policy === 'leap'))
        && $day['day'] === ($last ? min($anchor['day'], $day['length']) : $anchor['day']);
    }
}
