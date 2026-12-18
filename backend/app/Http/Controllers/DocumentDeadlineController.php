<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DocumentDeadlineController
{
    public function __invoke(Request $r, string $scope, int $space, ?int $id = null)
    {
        abort_unless(in_array($scope, ['personal', 'household'], true), 404);
        return DB::transaction(function () use ($r, $scope, $space, $id) {
            DB::table($scope === 'personal' ? 'users' : 'households')->where('id', $space)->lockForUpdate()->first(['id']) ?? abort(404);
            $tenant = new CalendarScope($scope, $space, true);
            $query = DB::table('document_deadlines')->where($tenant->key, $space);
            if ($r->isMethodSafe()) {
                $filters = $r->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|in:insurance,inspection,passport,other', 'status' => 'nullable|in:all,soon,expired', 'page' => 'sometimes|integer|min:1|max:100000']);
                if (!empty($filters['q'])) $query->where('name', 'like', '%'.$filters['q'].'%');
                if (!empty($filters['category'])) $query->where('category', $filters['category']);
                $today = now('Asia/Ho_Chi_Minh')->toDateString();
                if (($filters['status'] ?? '') === 'expired') $query->where('expires_on', '<', $today);
                if (($filters['status'] ?? '') === 'soon') $query->whereBetween('expires_on', [$today, now('Asia/Ho_Chi_Minh')->addDays(30)->toDateString()]);
                $page = $query->orderBy('expires_on')->orderBy('id')->paginate(12);
                foreach ($page as $row) {
                    $row->lead_days = json_decode($row->lead_days, true);
                    $row->can_manage = Gate::allows('write-event', [$tenant->role, $row->created_by]);
                }
                return response()->json(['items' => $page->items(), 'count' => $page->total(), 'last_page' => $page->lastPage(), 'today' => $today])->header('Cache-Control', 'private, no-store');
            }
            $row = $id ? (clone $query)->where('id', $id)->lockForUpdate()->first() : null;
            abort_if($id && !$row, 404);
            $tenant->authorize($row);
            if ($row) {
                $version = $r->validate(['version' => 'required|integer|min:1'])['version'];
                abort_if((int) $version !== (int) $row->version, 409, 'Giấy tờ đã thay đổi. Hãy tải lại.');
            }
            if ($r->isMethod('delete')) {
                $this->clearEvents($id);
                $query->where('id', $id)->delete();
            } else {
                $data = $r->validate(['name' => 'required|string|max:100', 'category' => 'required|in:insurance,inspection,passport,other', 'expires_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31', 'reminder_time' => 'required|date_format:H:i', 'lead_days' => 'present|array|list|max:8', 'lead_days.*' => 'required|integer|min:0|max:30|distinct', 'note' => 'nullable|string|max:500']);
                $leads = array_map('intval', $data['lead_days']);
                rsort($leads);
                $data['lead_days'] = json_encode($leads);
                $data['updated_at'] = now();
                if ($row) {
                    $query->where('id', $id)->update($data + ['version' => $row->version + 1]);
                } else {
                    abort_if($query->count() >= 500, 422, 'Tối đa 500 giấy tờ trong một không gian.');
                    $id = DB::table('document_deadlines')->insertGetId($data + [$tenant->key => $space, 'created_by' => auth()->id(), 'created_at' => now()]);
                }
                // Preserve done/snooze/deliveries on edits that do not alter the schedule.
                $scheduleChanged = !$row || $row->expires_on !== $data['expires_on'] || $row->reminder_time !== $data['reminder_time'] || array_map('intval', json_decode($row->lead_days, true)) !== $leads;
                if ($scheduleChanged) {
                    $this->clearEvents($id);
                    foreach ($leads as $days) {
                        $event = DB::table('events')->insertGetId([$tenant->key => $space, 'created_by' => $row?->created_by ?? auth()->id(), 'title' => mb_substr('Giấy tờ · '.$data['name'].' · '.($days ? 'trước '.$days.' ngày' : 'đúng ngày'), 0, 120), 'starts_on' => $data['expires_on'], 'recurrence' => 'once', 'leap_policy' => 'regular', 'missing_policy' => 'last', 'lead_days' => $days, 'reminder_time' => $data['reminder_time'], 'created_at' => now(), 'updated_at' => now()]);
                        DB::table('document_deadline_events')->insert(['document_deadline_id' => $id, 'event_id' => $event]);
                    }
                } else {
                    foreach (DB::table('document_deadline_events')->where('document_deadline_id', $id)->pluck('event_id') as $eventId) {
                        $event = DB::table('events')->where('id', $eventId)->first(['lead_days']);
                        DB::table('events')->where('id', $eventId)->update(['title' => mb_substr('Giấy tờ · '.$data['name'].' · '.($event->lead_days ? 'trước '.$event->lead_days.' ngày' : 'đúng ngày'), 0, 120), 'updated_at' => now()]);
                    }
                }
            }
            DB::table('audit_logs')->insert(($scope === 'household' ? ['household_id' => $space] : []) + ['actor_id' => auth()->id(), 'action' => 'documents.'.$r->method(), 'subject_id' => $id, 'created_at' => now()]);
            return response()->noContent()->header('Cache-Control', 'private, no-store');
        }, 3);
    }

    private function clearEvents(int $id): void
    {
        $ids = DB::table('document_deadline_events')->where('document_deadline_id', $id)->pluck('event_id');
        DB::table('events')->whereIn('id', $ids)->delete();
    }
}
