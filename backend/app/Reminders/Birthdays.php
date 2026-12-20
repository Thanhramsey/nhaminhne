<?php

namespace App\Reminders;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class Birthdays
{
    public static function upcoming(int $user): array
    {
        $today = CarbonImmutable::today('Asia/Ho_Chi_Minh');
        $rows = DB::table('tool_records as p')
            ->join('family_group_members as m', fn ($j) => $j->on('m.family_group_id', '=', 'p.family_group_id')->where('m.user_id', $user))
            ->join('family_groups as f', 'f.id', '=', 'p.family_group_id')
            ->leftJoin('family_group_members as linked', fn ($j) => $j->on('linked.family_group_id', '=', 'p.family_group_id')->on('linked.user_id', '=', 'p.linked_user_id'))
            ->leftJoin('users as u', 'u.id', '=', 'linked.user_id')
            ->leftJoin('profile_family_shares as s', fn ($j) => $j->on('s.family_group_id', '=', 'p.family_group_id')->on('s.user_id', '=', 'u.id')->where('s.show_birth', true))
            ->where('p.module', 'people')->whereNull('u.deleted_at')
            ->orderBy('p.id')
            ->get(['p.id', 'p.name', 'p.details', 'f.name as family', 'u.id as linked_id',
                DB::raw('CASE WHEN s.user_id IS NOT NULL THEN u.birth_on END as shared_birth')]);

        $items = [];
        foreach ($rows as $row) {
            $details = json_decode($row->details, true);
            // Manual tree dates already visible to family members are separate from account consent.
            $birth = $row->shared_birth ?: ($details['birth'] ?? null);
            if (!$birth || !empty($details['death']) || $birth > $today->toDateString()) continue;
            $born = CarbonImmutable::parse($birth, 'Asia/Ho_Chi_Minh');
            foreach ([$today->year, $today->year + 1] as $year) {
                $day = $born->day;
                if ($born->month === 2 && $day === 29 && !checkdate(2, 29, $year)) $day = 28;
                $date = $today->setDate($year, $born->month, $day);
                $days = (int) $today->diffInDays($date, false);
                if ($days < 0 || $days > 30 || $year <= $born->year) continue;
                $key = ($row->linked_id ? 'u'.$row->linked_id : 'p'.$row->id).'-'.$date->toDateString();
                $items[$key] ??= [
                    'name' => $row->name, 'family' => $row->family, 'date' => $date->toDateString(),
                    'days' => $days, 'age' => $year - $born->year, 'adjusted' => $day !== $born->day,
                ];
            }
        }
        uasort($items, static fn ($a, $b) => $a['days'] <=> $b['days']);
        return $items;
    }
}
