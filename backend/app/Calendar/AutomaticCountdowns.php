<?php

namespace App\Calendar;

use Carbon\CarbonImmutable as Day;
use Illuminate\Support\Facades\DB;

final class AutomaticCountdowns
{
    public static function items(int $household, string $today): array
    {
        // Civil UTC dates for the lunar table; today's date itself is supplied by the VN server clock.
        $from = Day::parse($today, 'UTC');
        $to = $from->addDays(366)->min(Day::parse('2099-12-31', 'UTC'));
        $calendar = new Recurrence(); $items = []; $seen = [];
        $add = function (string $key, string $name, Day $date, string $category, string $source, ?string $note = null) use (&$items, &$seen, $from, $to) {
            if ($date < $from || $date > $to || isset($seen[$key])) return;
            $seen[$key] = true;
            $items[] = ['id' => 'auto:'.$key, 'name' => $name, 'target_on' => $date->toDateString(),
                'category' => $category, 'source' => $source, 'automatic' => true, 'note' => $note,
                'days' => (int) $from->diffInDays($date, false)];
        };
        $annual = function (string $value) use ($from, $to): ?Day {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) return null;
            try { $anchor = Day::createFromFormat('!Y-m-d', $value, 'UTC'); } catch (\Throwable) { return null; }
            if (!$anchor || $anchor->toDateString() !== $value || $anchor > $from) return null;
            foreach ([$from->year, $from->year + 1] as $year) {
                if ($year > 2099) continue;
                $date = $from->setDate($year, $anchor->month, min($anchor->day, $anchor->month === 2 ? ($from->setDate($year, 2, 1)->daysInMonth) : $anchor->daysInMonth));
                if ($date >= $from && $date <= $to) return $date;
            }
            return null;
        };
        $families = DB::table('family_groups as f')->join('family_group_members as m', 'm.family_group_id', '=', 'f.id')
            ->where('m.user_id', auth()->id())->pluck('f.name', 'f.id');
        $events = (new CalendarScope('household', $household))->readableEvents()
            ->whereIn('recurrence', ['once', 'yearly', 'lunar'])->where('starts_on', '<=', $to->toDateString())
            ->where(fn ($q) => $q->where('recurrence', '!=', 'once')->orWhere('starts_on', '>=', $today))
            ->orderBy('id')->get(['id', 'title', 'starts_on', 'recurrence', 'missing_policy', 'leap_policy', 'family_group_id']);
        foreach ($events as $event) {
            foreach ($calendar->dates($event, $from, $to) as $date) {
                $category = preg_match('/sinh nh[aậ]t/ui', $event->title) ? 'birthday' : (preg_match('/giỗ/ui', $event->title) ? 'anniversary' : 'event');
                $add('event:'.$event->id, $event->title, $date, $category, $event->family_group_id ? 'Lịch · '.$families->get($event->family_group_id) : 'Lịch hộ', 'Cập nhật tại Lịch gia đình.');
                break; // Only the next occurrence, not an unbounded series.
            }
        }
        $people = DB::table('tool_records as p')->where('p.module', 'people')->whereIn('p.family_group_id', $families->keys())
            ->leftJoin('family_group_members as m', fn ($j) => $j->on('m.family_group_id', '=', 'p.family_group_id')->on('m.user_id', '=', 'p.linked_user_id'))
            ->leftJoin('users as u', 'u.id', '=', 'm.user_id')
            ->leftJoin('profile_family_shares as s', fn ($j) => $j->on('s.family_group_id', '=', 'p.family_group_id')->on('s.user_id', '=', 'u.id')->where('s.show_birth', true))
            ->whereNull('u.deleted_at')->orderBy('p.id')->get(['p.id', 'p.name', 'p.details', 'p.family_group_id', 'p.event_id', 'u.id as linked_id',
                DB::raw('CASE WHEN s.user_id IS NOT NULL THEN u.birth_on END as shared_birth')]);
        foreach ($people as $person) {
            $d = json_decode($person->details, true) ?? [];
            $birth = $person->shared_birth ?: ($d['birth'] ?? null);
            $birthdayKey = 'birthday:'.($person->linked_id ? 'u'.$person->linked_id : 'p'.$person->id);
            $linkedBirthday = $events->contains(fn ($e) => (int) $e->id === (int) $person->event_id && $e->recurrence === 'yearly' && $e->starts_on === $birth)
                && isset($seen['event:'.$person->event_id]);
            if ($linkedBirthday) {
                $items = array_values(array_filter($items, fn ($i) => $i['id'] !== 'auto:'.$birthdayKey));
                $seen[$birthdayKey] = true;
                foreach ($items as &$item) if ($item['id'] === 'auto:event:'.$person->event_id) $item['category'] = 'birthday';
                unset($item);
            }
            if ($birth && empty($d['death']) && ($date = $annual($birth))) {
                $add($birthdayKey, 'Sinh nhật · '.$person->name, $date, 'birthday', 'Gia phả · '.$families->get($person->family_group_id), 'Ngày 29/2 dùng 28/2 vào năm không nhuận.');
            }
            // Anniversary is explicitly a solar reference for the lunar death anniversary, never infer from death_on.
            $linkedAnniversary = $events->contains(fn ($e) => (int) $e->id === (int) $person->event_id && $e->recurrence === 'lunar' && $e->starts_on === ($d['anniversary'] ?? null));
            if ($linkedAnniversary) {
                foreach ($items as &$item) if ($item['id'] === 'auto:event:'.$person->event_id) $item['category'] = 'anniversary';
                unset($item);
            }
            if (!empty($d['anniversary']) && !$linkedAnniversary) {
                $event = (object) ['starts_on' => $d['anniversary'], 'recurrence' => 'lunar', 'leap_policy' => 'regular', 'missing_policy' => 'last'];
                foreach ($calendar->dates($event, $from, $to) as $date) {
                    $add('anniversary:'.$person->id, 'Ngày giỗ · '.$person->name, $date, 'anniversary', 'Gia phả · '.$families->get($person->family_group_id), 'Theo mốc giỗ đã nhập, tháng âm thường; ngày thiếu dùng cuối tháng.');
                    break;
                }
            }
        }
        $children = DB::table('child_profiles as c')->join('child_household_shares as s', 's.child_id', '=', 'c.id')
            ->join('household_members as owner', fn ($j) => $j->on('owner.household_id', '=', 's.household_id')->on('owner.user_id', '=', 'c.owner_user_id'))
            ->join('users as u', 'u.id', '=', 'c.owner_user_id')->whereNull('u.deleted_at')->where('s.household_id', $household)
            ->get(['c.id', 'c.name', 'c.birth_on', 'c.linked_user_id']);
        foreach ($children as $child) if ($child->birth_on && ($date = $annual($child->birth_on))) {
            $add('birthday:'.($child->linked_user_id ? 'u'.$child->linked_user_id : 'c'.$child->id), 'Sinh nhật · '.$child->name, $date, 'birthday', 'Bé nhà mình · Hồ sơ chia sẻ với hộ');
        }
        $fixed = ['01-01' => 'Tết Dương lịch', '04-30' => 'Ngày Thống nhất', '05-01' => 'Quốc tế Lao động',
            '07-27' => 'Ngày Tổ quốc tri ân', '09-02' => 'Quốc khánh', '11-24' => 'Ngày Văn hóa Việt Nam'];
        for ($date = $from; $date <= $to; $date = $date->addDay()) {
            $lunar = $calendar->lunar($date);
            $title = $fixed[$date->format('m-d')] ?? null;
            if (!$lunar['leap'] && $lunar['month'] === 1 && $lunar['day'] === 1) $title = 'Tết Nguyên đán';
            if (!$lunar['leap'] && $lunar['month'] === 3 && $lunar['day'] === 10) $title = 'Giỗ Tổ Hùng Vương';
            if ($title) $add('holiday:'.$title, $title, $date, 'holiday', 'Ngày lễ Việt Nam', 'Mốc ngày lễ để lên kế hoạch. Lịch nghỉ bù, số ngày nghỉ và nghỉ phép theo thông báo của cơ quan.');
        }
        return $items; // Identity keys, not matching names, deduplicate people across shared sources.
    }
}
