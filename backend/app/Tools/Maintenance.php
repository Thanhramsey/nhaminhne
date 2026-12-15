<?php

namespace App\Tools;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class Maintenance
{
    public static function reminders(Registry $tools, object $row, Request $r): void
    {
        if (! $r->exists('reminders')) {
            return;
        }
        $data = $r->validate([
            'reminders' => 'present|array|list|max:8',
            'reminders.*.date' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31',
            'reminders.*.label' => 'required|string|max:30',
            'reminders.*.recurrence' => 'required|in:once,monthly,yearly,lunar',
        ])['reminders'];
        $old = DB::table('tool_reminders')->where('tool_record_id', $row->id)->pluck('event_id');
        DB::table('events')->whereIn('id', $old)->delete();
        foreach ($data as $item) {
            $event = DB::table('events')->insertGetId([
                $tools->tenant->key => $tools->tenant->id, 'created_by' => $row->created_by, 'title' => mb_substr($item['label'].' · '.$row->name, 0, 120),
                'starts_on' => $item['date'], 'recurrence' => $item['recurrence'], 'leap_policy' => 'regular', 'missing_policy' => 'last', 'lead_days' => 3, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('tool_reminders')->insert(['tool_record_id' => $row->id, 'event_id' => $event, 'label' => $item['label'], 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public static function advance(object $row, array &$data): void
    {
        $details = json_decode($row->details, true);
        if (empty($details['due']) || empty($details['period'])) {
            return;
        }
        $due = $details['due'];
        abort_if(DB::table('tool_logs')->where('tool_record_id', $row->id)->where('cycle_due', $due)->exists(), 409);
        // Preserve day-of-month from the first cycle, including after February.
        $anchor = $details['anchor_day'] ?? (int) substr($due, 8);
        $next = CarbonImmutable::parse($due)->startOfMonth()->addMonths((int) $details['period']);
        $next = $next->day(min($anchor, $next->daysInMonth))->toDateString();
        abort_if($next > '2099-12-31', 422);
        $data['cycle_due'] = $due;
        $data['next_due'] = $next;
        $details['due'] = $next;
        $details['anchor_day'] = $anchor;
        DB::table('tool_records')->where('id', $row->id)->update(['details' => json_encode($details), 'version' => $row->version + 1, 'updated_at' => now()]);
        $events = DB::table('tool_reminders')->where('tool_record_id', $row->id)->where('label', 'Hạn thanh toán')->pluck('event_id')->all();
        if ($row->event_id) {
            $events[] = $row->event_id;
        }
        DB::table('events')->whereIn('id', $events)->update(['starts_on' => $next, 'recurrence' => 'once', 'updated_at' => now()]);
        DB::table('reminder_states')->whereIn('event_id', $events)->delete();
        DB::table('inbox_items')->whereIn('event_id', $events)->delete();
    }

    public static function changeLog(Registry $tools, object $row, Request $r): void
    {
        $query = DB::table('tool_logs')->where('tool_record_id', $row->id)->where('id', $r->route('file'));
        $log = $query->lockForUpdate()->first() ?? abort(404);
        $input = $r->validate(['version' => 'required|integer|min:1']);
        abort_if((int) $input['version'] !== $log->version, 409);
        if ($r->isMethod('delete')) {
            if ($log->cycle_due) {
                $details = json_decode($row->details, true);
                abort_unless(($details['due'] ?? null) === $log->next_due && ! DB::table('tool_logs')->where('tool_record_id', $row->id)->where('id', '>', $log->id)->exists(), 409);
                $details['due'] = $log->cycle_due;
                DB::table('tool_records')->where('id', $row->id)->update(['details' => json_encode($details), 'version' => $row->version + 1, 'updated_at' => now()]);
                $events = DB::table('tool_reminders')->where('tool_record_id', $row->id)->where('label', 'Hạn thanh toán')->pluck('event_id')->all();
                if ($row->event_id) {
                    $events[] = $row->event_id;
                }
                DB::table('events')->whereIn('id', $events)->update(['starts_on' => $log->cycle_due, 'recurrence' => 'once', 'updated_at' => now()]);
                DB::table('inbox_items')->whereIn('event_id', $events)->delete();
                DB::table('reminder_states')->whereIn('event_id', $events)->delete();
            }
            $query->delete();
        } else {
            $data = $r->validate(['amount' => 'required|integer|min:0|max:999999999999', 'note' => 'nullable|string|max:240']);
            $query->update($data + ['version' => $log->version + 1, 'updated_at' => now()]);
        }
    }

    public static function delete(Registry $tools, object $row): void
    {
        $r = request()->validate(['version' => 'required|integer|min:1']);
        abort_if((int) $r['version'] !== $row->version, 409);
        $paths = DB::table('tool_attachments')->where('tool_record_id', $row->id)->pluck('path')->all();
        $events = DB::table('tool_reminders')->where('tool_record_id', $row->id)->pluck('event_id')->all();
        if ($row->event_id) {
            $events[] = $row->event_id;
        }
        $tools->rows()->where('id', $row->id)->delete();
        DB::table('events')->whereIn('id', $events)->delete();
        DB::afterCommit(fn () => Storage::disk('local')->delete($paths));
    }
}
