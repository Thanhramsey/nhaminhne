<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarScope;
use App\Spaces\FamilyAdministration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

final class DocumentDeadlineController
{
    private const FILE_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __invoke(Request $r, string $scope, int $space, ?int $id = null)
    {
        if ($scope === 'family_group') {
            abort_unless($r->isMethodSafe(), 404);

            return $this->familyIndex($r, $space);
        }

        abort_unless(in_array($scope, ['personal', 'household'], true), 404);
        $createdPaths = $removedPaths = [];
        $uploads = $r->file('files', []);
        $attempts = is_array($uploads) && $uploads ? 1 : 3;

        try {
            $response = DB::transaction(function () use ($r, $scope, $space, $id, &$createdPaths, &$removedPaths) {
                DB::table($scope === 'personal' ? 'users' : 'households')
                    ->where('id', $space)->lockForUpdate()->first(['id']) ?? abort(404);
                $tenant = new CalendarScope($scope, $space, true);
                $query = DB::table('document_deadlines')->where($tenant->key, $space);
                if ($r->isMethodSafe()) {
                    return $this->index($r, $query, $tenant->role, $scope, $space);
                }

                $row = $id ? (clone $query)->where('id', $id)->lockForUpdate()->first() : null;
                abort_if($id && ! $row, 404);
                $tenant->authorize($row);
                if ($row) {
                    $version = $r->validate(['version' => 'required|integer|min:1'])['version'];
                    abort_if((int) $version !== (int) $row->version, 409, 'Giấy tờ đã thay đổi. Hãy tải lại.');
                }
                if ($r->isMethod('delete')) {
                    $removedPaths = DB::table('document_deadline_files')
                        ->where('document_deadline_id', $id)->lockForUpdate()->pluck('path')->all();
                    $this->clearEvents($id);
                    $query->where('id', $id)->delete();
                } else {
                    if (is_string($r->input('lead_days_json'))) {
                        $leadDays = json_decode($r->input('lead_days_json'), true);
                        abort_unless(is_array($leadDays) && array_is_list($leadDays), 422, 'Mốc nhắc không hợp lệ.');
                        $r->merge(['lead_days' => $leadDays]);
                    }
                    $data = $r->validate([
                        'name' => 'required|string|max:100',
                        'category' => 'required|in:insurance,inspection,passport,birth_certificate,other',
                        'expires_on' => 'present|nullable|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31',
                        'reminder_time' => 'required|date_format:H:i',
                        'lead_days' => 'present|array|list|max:8',
                        'lead_days.*' => 'required|integer|min:0|max:30|distinct',
                        'note' => 'nullable|string|max:500',
                        'shared_family_group_id' => $scope === 'household' ? 'sometimes|nullable|integer|min:1' : 'prohibited',
                        'files' => 'sometimes|array|max:5',
                        'files.*' => 'required|file|max:10240|mimes:pdf,jpg,jpeg,png',
                        'remove_file_ids' => 'sometimes|array|max:5',
                        'remove_file_ids.*' => 'required|integer|min:1|distinct',
                    ]);
                    $leads = array_map('intval', $data['lead_days']);
                    rsort($leads);
                    abort_if($data['expires_on'] === null && $leads !== [], 422, 'Giấy tờ không có hạn sử dụng thì không thể có lịch nhắc.');
                    $data['lead_days'] = json_encode($leads);
                    $data['updated_at'] = now();
                    $shareGroup = $data['shared_family_group_id'] ?? null;
                    $updateShare = $scope === 'household' && (! $row || array_key_exists('shared_family_group_id', $data));

                    if ($updateShare && $shareGroup) {
                        FamilyAdministration::household((int) $shareGroup, $space);
                    }

                    unset($data['files'], $data['remove_file_ids'], $data['shared_family_group_id']);
                    if ($row) {
                        $query->where('id', $id)->update($data + ['version' => $row->version + 1]);
                    } else {
                        abort_if($query->count() >= 500, 422, 'Tối đa 500 giấy tờ trong một không gian.');
                        $id = DB::table('document_deadlines')->insertGetId($data + [
                            $tenant->key => $space,
                            'created_by' => auth()->id(),
                            'created_at' => now(),
                        ]);
                    }

                    if ($updateShare) {
                        DB::table('document_deadline_family_shares')->where('document_deadline_id', $id)->delete();
                        if ($shareGroup) {
                            DB::table('document_deadline_family_shares')->insert([
                                'document_deadline_id' => $id,
                                'household_id' => $space,
                                'family_group_id' => $shareGroup,
                            ]);
                        }
                    }

                    $fileRows = DB::table('document_deadline_files')
                        ->where('document_deadline_id', $id)->lockForUpdate()->get(['id', 'path']);
                    $removeIds = array_map('intval', $r->input('remove_file_ids', []));
                    foreach ($removeIds as $removeId) {
                        abort_unless($fileRows->contains(fn ($file) => (int) $file->id === $removeId), 404);
                    }
                    $newFiles = $r->file('files', []);
                    abort_if($fileRows->count() - count($removeIds) + count($newFiles) > 5, 422, 'Mỗi giấy tờ tối đa 5 tệp.');
                    if ($removeIds) {
                        $removedPaths = array_merge($removedPaths, $fileRows->whereIn('id', $removeIds)->pluck('path')->all());
                        DB::table('document_deadline_files')->where('document_deadline_id', $id)->whereIn('id', $removeIds)->delete();
                    }

                    foreach ($newFiles as $file) {
                        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()) ?: '';
                        $extension = self::FILE_EXTENSIONS[$mime] ?? abort(422, 'Chỉ nhận tệp PDF, JPG hoặc PNG.');
                        $path = Storage::disk('local')->putFileAs('document-files', $file, Str::uuid().'.'.$extension);
                        abort_unless($path, 503, 'Không lưu được tệp giấy tờ.');
                        $createdPaths[] = $path;
                        DB::table('document_deadline_files')->insert([
                            'document_deadline_id' => $id,
                            'path' => $path,
                            'mime' => $mime,
                            'size' => $file->getSize(),
                            'created_by' => auth()->id(),
                            'created_at' => now(),
                        ]);
                    }

                    $scheduleChanged = ! $row
                        || $row->expires_on !== $data['expires_on']
                        || $row->reminder_time !== $data['reminder_time']
                        || array_map('intval', json_decode($row->lead_days, true)) !== $leads;
                    if ($scheduleChanged) {
                        $this->clearEvents($id);
                        foreach ($leads as $days) {
                            $event = DB::table('events')->insertGetId([
                                $tenant->key => $space,
                                'created_by' => $row?->created_by ?? auth()->id(),
                                'title' => mb_substr('Giấy tờ · '.$data['name'].' · '.($days ? 'trước '.$days.' ngày' : 'đúng ngày'), 0, 120),
                                'starts_on' => $data['expires_on'],
                                'recurrence' => 'once',
                                'leap_policy' => 'regular',
                                'missing_policy' => 'last',
                                'lead_days' => $days,
                                'reminder_time' => $data['reminder_time'],
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            DB::table('document_deadline_events')->insert(['document_deadline_id' => $id, 'event_id' => $event]);
                        }
                    } else {
                        foreach (DB::table('document_deadline_events')->where('document_deadline_id', $id)->pluck('event_id') as $eventId) {
                            $event = DB::table('events')->where('id', $eventId)->first(['lead_days']);
                            DB::table('events')->where('id', $eventId)->update([
                                'title' => mb_substr('Giấy tờ · '.$data['name'].' · '.($event->lead_days ? 'trước '.$event->lead_days.' ngày' : 'đúng ngày'), 0, 120),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
                DB::table('audit_logs')->insert(($scope === 'household' ? ['household_id' => $space] : []) + [
                    'actor_id' => auth()->id(),
                    'action' => 'documents.'.$r->method(),
                    'subject_id' => $id,
                    'created_at' => now(),
                ]);

                return response()->noContent()->header('Cache-Control', 'private, no-store');
            }, $attempts);
        } catch (Throwable $error) {
            if ($createdPaths && ! Storage::disk('local')->delete($createdPaths)) {
                Log::warning('Document file cleanup failed after rollback', ['file_count' => count($createdPaths)]);
            }
            throw $error;
        }

        if ($removedPaths && ! Storage::disk('local')->delete($removedPaths)) {
            Log::warning('Document file cleanup failed after commit', ['file_count' => count($removedPaths)]);
        }

        return $response;
    }

    private function index(Request $r, $query, string $role, string $scope, int $space)
    {
        $filters = $r->validate([
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|in:insurance,inspection,passport,birth_certificate,other',
            'status' => 'nullable|in:all,soon,expired',
            'page' => 'sometimes|integer|min:1|max:100000',
        ]);
        if (! empty($filters['q'])) $query->where('name', 'like', '%'.$filters['q'].'%');
        if (! empty($filters['category'])) $query->where('category', $filters['category']);
        $today = now('Asia/Ho_Chi_Minh')->toDateString();
        if (($filters['status'] ?? '') === 'expired') $query->whereNotNull('expires_on')->where('expires_on', '<', $today);
        if (($filters['status'] ?? '') === 'soon') $query->whereNotNull('expires_on')->whereBetween('expires_on', [$today, now('Asia/Ho_Chi_Minh')->addDays(30)->toDateString()]);
        $page = $query->orderByRaw('expires_on IS NULL')->orderBy('expires_on')->orderBy('id')->paginate(12);
        $shareOptions = $scope === 'household' && $role !== 'viewer' ? $this->shareOptions($space) : [];

        return response()->json([
            'items' => $this->present($page->items(), $role),
            'count' => $page->total(),
            'last_page' => $page->lastPage(),
            'today' => $today,
            'share_options' => $shareOptions,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function familyIndex(Request $r, int $family)
    {
        abort_unless(DB::table('family_group_members')
            ->where('family_group_id', $family)
            ->where('user_id', auth()->id())
            ->exists(), 404);
        $filters = $r->validate([
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|in:insurance,inspection,passport,birth_certificate,other',
            'status' => 'nullable|in:all,soon,expired',
            'page' => 'sometimes|integer|min:1|max:100000',
        ]);
        $query = DB::table('document_deadlines as d')
            ->join('document_deadline_family_shares as s', 's.document_deadline_id', '=', 'd.id')
            ->join('family_account_households as l', function ($join) {
                $join->on('l.family_group_id', '=', 's.family_group_id')
                    ->on('l.household_id', '=', 's.household_id');
            })
            ->join('household_members as owner', function ($join) {
                $join->on('owner.household_id', '=', 'l.household_id')
                    ->on('owner.user_id', '=', 'l.approved_by')
                    ->where('owner.role', 'owner');
            })
            ->join('family_group_members as member', function ($join) {
                $join->on('member.family_group_id', '=', 's.family_group_id')
                    ->where('member.user_id', auth()->id());
            })
            ->where('s.family_group_id', $family)
            ->select('d.*');
        if (! empty($filters['q'])) $query->where('d.name', 'like', '%'.$filters['q'].'%');
        if (! empty($filters['category'])) $query->where('d.category', $filters['category']);
        $today = now('Asia/Ho_Chi_Minh')->toDateString();
        if (($filters['status'] ?? '') === 'expired') $query->whereNotNull('d.expires_on')->where('d.expires_on', '<', $today);
        if (($filters['status'] ?? '') === 'soon') $query->whereNotNull('d.expires_on')->whereBetween('d.expires_on', [$today, now('Asia/Ho_Chi_Minh')->addDays(30)->toDateString()]);
        $page = $query->orderByRaw('d.expires_on IS NULL')->orderBy('d.expires_on')->orderBy('d.id')->paginate(12);

        return response()->json([
            'items' => $this->present($page->items(), 'viewer'),
            'count' => $page->total(),
            'last_page' => $page->lastPage(),
            'today' => $today,
            'share_options' => [],
        ])->header('Cache-Control', 'private, no-store');
    }

    private function present(array $rows, string $role): array
    {
        if (! $rows) return [];
        $ids = array_map(fn ($row) => (int) $row->id, $rows);
        $files = DB::table('document_deadline_files')->whereIn('document_deadline_id', $ids)
            ->orderBy('id')->get(['id', 'document_deadline_id', 'mime', 'size'])->groupBy('document_deadline_id');
        $shares = DB::table('document_deadline_family_shares as s')
            ->join('family_account_households as l', function ($join) {
                $join->on('l.family_group_id', '=', 's.family_group_id')
                    ->on('l.household_id', '=', 's.household_id');
            })
            ->join('household_members as owner', function ($join) {
                $join->on('owner.household_id', '=', 'l.household_id')
                    ->on('owner.user_id', '=', 'l.approved_by')
                    ->where('owner.role', 'owner');
            })
            ->join('family_groups as f', 'f.id', '=', 's.family_group_id')
            ->whereIn('s.document_deadline_id', $ids)
            ->get(['s.document_deadline_id', 's.family_group_id', 'f.name'])
            ->keyBy('document_deadline_id');

        return array_map(function ($row) use ($files, $shares, $role) {
            $share = $shares->get($row->id);

            return [
                'id' => (int) $row->id,
                'name' => $row->name,
                'category' => $row->category,
                'expires_on' => $row->expires_on,
                'reminder_time' => $row->reminder_time,
                'lead_days' => json_decode($row->lead_days, true),
                'note' => $row->note,
                'version' => (int) $row->version,
                'can_manage' => Gate::allows('write-event', [$role, $row->created_by]),
                'shared_family_group_id' => $share ? (int) $share->family_group_id : null,
                'shared_family_group_name' => $share?->name,
                'files' => $files->get($row->id, collect())->map(fn ($file) => [
                    'id' => (int) $file->id,
                    'mime' => $file->mime,
                    'size' => (int) $file->size,
                ])->values()->all(),
            ];
        }, $rows);
    }

    private function shareOptions(int $household): array
    {
        return DB::table('family_account_households as l')
            ->join('household_members as owner', function ($join) {
                $join->on('owner.household_id', '=', 'l.household_id')
                    ->on('owner.user_id', '=', 'l.approved_by')
                    ->where('owner.role', 'owner');
            })
            ->join('family_groups as f', 'f.id', '=', 'l.family_group_id')
            ->where('l.household_id', $household)
            ->orderBy('f.name')
            ->get(['f.id', 'f.name'])
            ->map(fn ($group) => ['id' => (int) $group->id, 'name' => $group->name])
            ->all();
    }

    private function clearEvents(int $id): void
    {
        $ids = DB::table('document_deadline_events')->where('document_deadline_id', $id)->pluck('event_id');
        DB::table('events')->whereIn('id', $ids)->delete();
    }
}
