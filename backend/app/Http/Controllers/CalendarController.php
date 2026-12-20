<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarScope;
use App\Calendar\Recurrence;
use Carbon\CarbonImmutable as Day;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CalendarController
{
    private const DATE = 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31';

    public function __construct(private Recurrence $calendar) {}

    public function index(Request $r, string $scope, int $space)
    {
        $tenant = new CalendarScope($scope, $space);
        $data = $r->validate(['from' => self::DATE, 'to' => self::DATE.'|after_or_equal:from', 'include_family' => 'sometimes|boolean']);
        $from = Day::parse($data['from']);
        $to = Day::parse($data['to']);
        abort_if($from->diffInDays($to) > 61, 422);
        $end = $to->addDays(30);
        $events = $tenant->readableEvents($r->boolean('include_family', true))->where('starts_on', '<=', $end)->where(function ($q) use ($from) {
            $q->where('recurrence', '!=', 'once')->orWhere('starts_on', '>=', $from->subDays(30)->toDateString());
        })->orderBy('id')->paginate(50);
        $states = DB::table('reminder_states')->where('user_id', auth()->id())->whereIn('event_id', $events->pluck('id'))->whereBetween('occurrence', [$from->subDays(30)->toDateString(), $end->toDateString()])->get()->keyBy(fn ($s) => $s->event_id.':'.$s->occurrence);
        $documentEvents = DB::table('document_deadline_events')->whereIn('event_id', $events->pluck('id'))->pluck('event_id')->all();
        $lunarEvents = DB::table('lunar_reminder_events')->where('user_id', auth()->id())->whereIn('event_id', $events->pluck('id'))->pluck('event_id')->all();
        $families = DB::table('family_groups as f')->join('family_group_members as m', 'm.family_group_id', '=', 'f.id')->where('m.user_id', auth()->id())->whereIn('f.id', $events->pluck('family_group_id')->filter())->pluck('f.name', 'f.id');
        $items = [];
        foreach ($events as $event) {
            if ($event->family_group_id && !$families->has($event->family_group_id)) continue;
            $occurrences = [];
            foreach ($this->calendar->dates($event, $from->subDays(30), $end) as $day) {
                $date = $day->toDateString();
                $state = $states->get($event->id.':'.$date);
                $remind = $event->lead_days === null ? null : ($state?->snooze_until ?? $day->subDays($event->lead_days)->toDateString());
                if (! $day->betweenIncluded($from, $to) && ! ($remind && $remind >= $data['from'] && $remind <= $data['to'])) {
                    continue;
                }
                $occurrences[] = ['date' => $date, 'remind' => $remind, 'done' => (bool) $state?->done];
            }
            if ($occurrences) {
                $event->source_scope = $event->family_group_id ? 'family_group' : ($event->household_id ? 'household' : 'personal');
                $event->source_space_id = $event->family_group_id ?? $event->household_id ?? $event->owner_user_id;
                $event->source_name = $event->family_group_id ? $families->get($event->family_group_id) : null;
                $event->aggregated = $tenant->key === 'household_id' && $event->family_group_id !== null;
                $event->editable = !$event->aggregated && Gate::allows('write-event', [$tenant->role, $event->created_by]) && !in_array($event->id, $documentEvents) && !in_array($event->id, $lunarEvents);
                $event->occurrences = $occurrences;
                $items[] = $event;
            }
        }

        return response()->json(['events' => $items, 'last_page' => $events->lastPage()])->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $r, string $scope, int $space, ?int $event = null)
    {
        return DB::transaction(function () use ($r, $scope, $space, $event) {
            $tenant = new CalendarScope($scope, $space, true);
            $row = $event ? $tenant->events()->where('id', $event)->lockForUpdate()->first() : null;
            abort_if($event && ! $row, 404);
            $tenant->authorize($row);
            abort_if($event && DB::table('document_deadline_events')->where('event_id', $event)->exists(), 422, 'Sửa lịch nhắc tại Giấy tờ & hạn nhắc.');
            abort_if($event && DB::table('lunar_reminder_events')->where('event_id', $event)->exists(), 422, 'Sửa nhắc mùng 1/rằm tại Lịch → Xem ngày.');
            if ($r->isMethod('delete')) {
                $tenant->events()->where('id', $event)->delete();

                return response()->noContent();
            }
            $fields = $r->validate([
                'title' => 'required|string|max:120', 'starts_on' => self::DATE,
                'recurrence' => 'required|in:once,daily,weekly,monthly,yearly,lunar',
                'leap_policy' => 'required|in:regular,leap,both', 'missing_policy' => 'required|in:last,skip',
                'lead_days' => 'present|nullable|integer|min:0|max:30',
                'reminder_time' => 'sometimes|required|date_format:H:i',
                'reminder_repeat_days' => 'sometimes|required|integer|in:0,1,3,7',
            ]);
            $fields['reminder_time'] = $fields['reminder_time'] ?? $row?->reminder_time ?? '08:00';
            $fields['reminder_repeat_days'] = (int) ($fields['reminder_repeat_days'] ?? $row?->reminder_repeat_days ?? 0);
            if ($fields['lead_days'] !== null) {
                $fields['lead_days'] = (int) $fields['lead_days'];
            }
            $fields['updated_at'] = now();
            if (! $row) {
                $id = DB::table('events')->insertGetId($fields + [$tenant->key => $space, 'created_by' => auth()->id(), 'created_at' => now()]);

                return response()->json(['id' => $id], 201);
            }
            $tenant->events()->where('id', $event)->update($fields);
            foreach (['starts_on', 'recurrence', 'leap_policy', 'missing_policy', 'lead_days', 'reminder_time', 'reminder_repeat_days'] as $key) {
                if ($fields[$key] !== $row->$key) {
                    DB::table('reminder_states')->where('event_id', $event)->delete();
                    DB::table('inbox_items')->where('event_id', $event)->delete();
                    break;
                }
            }

            return response()->noContent();
        });
    }

    public function reminder(Request $r, string $scope, int $space, int $event)
    {
        return DB::transaction(function () use ($r, $scope, $space, $event) {
            $tenant = new CalendarScope($scope, $space, true);
            $row = $tenant->events()->where('id', $event)->lockForUpdate()->first();
            abort_unless($row && $row->lead_days !== null, 404);
            $input = $r->validate(['date' => self::DATE, 'action' => 'required|in:done,snooze,reset']);
            $day = Day::parse($input['date']);
            abort_unless($this->calendar->dates($row, $day, $day)->valid(), 422);
            $until = null;
            if ($input['action'] === 'snooze') {
                $until = Day::today('Asia/Ho_Chi_Minh')->addDay()->toDateString();
                abort_if($until <= $day->subDays($row->lead_days)->toDateString() || $until > $day->addDays(30)->toDateString(), 422);
            }
            DB::table('reminder_states')->upsert([['event_id' => $event, 'user_id' => auth()->id(), 'occurrence' => $input['date'], 'done' => $input['action'] === 'done', 'snooze_until' => $until, 'created_at' => now(), 'updated_at' => now()]], ['event_id', 'user_id', 'occurrence'], ['done', 'snooze_until', 'updated_at']);
            $oldItems = DB::table('inbox_items')->where('event_id', $event)->where('user_id', auth()->id())->where('occurrence', $input['date']);
            // Reset must allow the same occurrence/day to be generated and delivered again.
            if ($input['action'] === 'reset') $oldItems->delete();
            else $oldItems->whereNull('read_at')->update(['read_at' => now()]);

            return response()->noContent();
        });
    }
}
