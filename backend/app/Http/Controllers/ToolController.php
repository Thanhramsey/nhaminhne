<?php

namespace App\Http\Controllers;

use App\Profiles\ProfileData;
use App\Finance\Book;
use App\Finance\Entries;
use App\Spaces\Space;
use App\Tools\Maintenance;
use App\Tools\Registry;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class ToolController
{
    public function __invoke(Request $r, string $scope, int $space, string $module)
    {
        try {
            $result = DB::transaction(function () use ($r, $scope, $space, $module) {
                // Serialize graph mutations in the family space, before reading edges.
                $table = match ($scope) {
                    'household' => 'households','family_group' => 'family_groups',default => 'users'
                };
                DB::table($table)->where('id', $space)->lockForUpdate()->first(['id']);
                $tools = new Registry($module, $scope, $space);
                $action = $r->route()->getName();
                if (! $r->isMethodSafe()) {
                    DB::table('tool_audits')->insert(['actor_id' => auth()->id(), 'action' => $action, 'scope' => $scope, 'space_id' => $space, 'record_id' => $r->route('id'), 'created_at' => now()]);
                }
                if ($action === 'tools.index') {
                    $page = $tools->rows()->orderBy('id')->paginate(30);
                    foreach ($page as $row) {
                        $row->details = json_decode($row->details, true);
                    }
                    if ($module === 'people') {
                        ProfileData::people($page->items(), $space);
                    }
                    $candidates = $module === 'people' && $tools->tenant->role === 'owner' ? DB::table('family_group_members')->where('family_group_id', $space)->join('users', 'users.id', '=', 'user_id')->orderBy('users.name')->get(['users.id', 'users.name']) : [];
                    $edges = $module === 'people' ? DB::table('family_relationships')->where('family_group_id', $space)->get() : [];

                    return response()->json(['items' => $page->items(), 'count' => $page->total(), 'last_page' => $page->lastPage(), 'relationships' => $edges, 'account_candidates' => $candidates]);
                }
                if ($action === 'tools.link') {
                    $tools->link($r);

                    return response()->noContent();
                }
                if ($action === 'tools.unlink') {
                    $tools->write();
                    $query = DB::table('family_relationships')->where('family_group_id', $space)->where('id', $r->route('id'));
                    abort_unless($module === 'people' && $query->exists(), 404);
                    $query->delete();

                    return response()->noContent();
                }
                if ($action === 'tools.create') {
                    $tools->write();
                    $fields = $tools->fields($r);
                    $id = DB::table('tool_records')->insertGetId([$tools->tenant->key => $space, 'module' => $module, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()] + $fields);
                    $tools->reminder($r, $tools->record($id));
                    Maintenance::reminders($tools, $tools->record($id), $r);

                    return response()->json(['id' => $id], 201);
                }
                $row = $tools->record((int) $r->route('id'));
                if ($action === 'tools.account') {
                    abort_unless($module === 'people' && $scope === 'family_group', 404);
                    Space::Family->check($space, true);
                    $input = $r->validate(['user_id' => 'present|nullable|integer|min:1', 'version' => 'required|integer|min:1']);
                    abort_if((int) $input['version'] !== $row->version, 409);
                    if ($input['user_id']) {
                        abort_unless(DB::table('family_group_members')->where(['family_group_id' => $space, 'user_id' => $input['user_id']])->lockForUpdate()->exists(), 404);
                        abort_if($tools->rows()->where('linked_user_id', $input['user_id'])->where('id', '!=', $row->id)->exists(), 409);
                    }
                    $tools->rows()->where('id', $row->id)->update(['linked_user_id' => $input['user_id'], 'version' => $row->version + 1, 'updated_at' => now()]);

                    return response()->noContent();
                }
                if ($action === 'tools.show') {
                    $input = $r->validate([
                        'logs_q' => 'nullable|string|max:100',
                        'logs_page' => 'sometimes|integer|min:1|max:100000',
                        'logs_kind' => 'sometimes|in:all,fuel,repair,maintenance,payment',
                    ]);
                    $logsPageNumber = (int) ($input['logs_page'] ?? 1);
                    $logsKind = $input['logs_kind'] ?? 'all';
                    $logsQuery = DB::table('tool_logs')->where('tool_record_id', $row->id);
                    if ($logsKind !== 'all') {
                        $logsQuery->where('kind', $logsKind);
                    }
                    if (!empty($input['logs_q'])) $logsQuery->where('note', 'like', '%'.$input['logs_q'].'%');
                    $logsPage = $logsQuery->orderByDesc('day')->orderByDesc('id')->paginate(12, ['*'], 'logs_page', $logsPageNumber);
                    $logsCount = $logsPage->total();
                    $logs = collect($logsPage->items());
                    foreach ($logs as $log) {
                        $log->finance_linked = $log->finance_book_id !== null && $log->finance_transaction_id !== null;
                        unset($log->finance_book_id, $log->finance_transaction_id);
                    }
                    $rate = null;
                    $anchor = null;
                    $volume = 0;
                    $fuelLogs = DB::table('tool_logs')->where('tool_record_id', $row->id)->where('kind', 'fuel')->orderBy('day')->orderBy('odo')->orderBy('id')->get(['odo', 'millilitres', 'full']);
                    foreach ($fuelLogs as $log) {
                        if ($anchor !== null) {
                            $volume += $log->millilitres;
                        }
                        if ($log->full) {
                            if ($anchor !== null && $log->odo > $anchor) {
                                $rate = round($volume / 10 / ($log->odo - $anchor), 2);
                            }
                            $anchor = $log->odo;
                            $volume = 0;
                        }
                    }
                    $row->details = json_decode($row->details, true);
                    if ($module === 'people') {
                        ProfileData::people([$row], $space);
                    }
                    $event = $row->event_id ? DB::table('events')->where('id', $row->event_id)->first(['starts_on', 'recurrence']) : null;

                    $serviceTotal = DB::table('tool_logs')->where('tool_record_id', $row->id)->whereIn('kind', ['repair', 'maintenance'])->sum('amount');

                    return response()->json(['reminders' => DB::table('tool_reminders')->where('tool_record_id', $row->id)->join('events', 'events.id', '=', 'tool_reminders.event_id')->get(['label', 'starts_on as date', 'recurrence']), 'record' => $row, 'logs' => $logs, 'logs_page' => $logsPage->currentPage(), 'logs_last_page' => $logsPage->lastPage(), 'logs_count' => $logsCount, 'service_total' => (string) $serviceTotal, 'consumption' => $rate, 'reminder' => $event, 'attachments' => DB::table('tool_attachments')->where('tool_record_id', $row->id)->get(['id', 'mime', 'size'])]);
                }
                if ($action === 'tools.download') {
                    $file = DB::table('tool_attachments')->where('tool_record_id', $row->id)->where('id', $r->route('file'))->first() ?? abort(404);

                    return Storage::disk('local')->download($file->path, 'hoa-don.'.$this->ext($file->mime), ['Content-Type' => $file->mime, 'X-Content-Type-Options' => 'nosniff']);
                }
                $tools->write($row);
                switch ($action) {
                    case 'tools.remove':
                        Maintenance::delete($tools, $row);
                        break;
                    case 'tools.log-change':
                        Maintenance::changeLog($tools, $row, $r, $scope, $space);
                        break;
                    case 'tools.change':
                        $version = $r->validate(['version' => 'required|integer|min:1'])['version'];
                        abort_if((int) $version !== $row->version, 409);
                        $fields = $tools->fields($r);
                        $tools->rows()->where('id', $row->id)->update($fields + ['version' => $row->version + 1, 'updated_at' => now()]);
                        $row->name = $fields['name'];
                        $tools->reminder($r, $row);
                        Maintenance::reminders($tools, $row, $r);
                        break;
                    case 'tools.log':
                        abort_unless(in_array($module, ['vehicles', 'bills'], true), 404);
                        abort_if($module === 'vehicles' && $row->vehicle_type === 'electric_motorcycle' && $r->input('kind') === 'fuel', 422, 'Xe máy điện không ghi đổ xăng.');
                        $data = $r->validate(['day' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.now('Asia/Ho_Chi_Minh')->toDateString(), 'kind' => $module === 'bills' ? 'required|in:payment' : 'required|in:fuel,repair,maintenance', 'amount' => 'required|integer|min:0|max:999999999999', 'odo' => $module === 'vehicles' ? 'required|integer|min:0|max:10000000' : 'nullable', 'millilitres' => 'nullable|required_if:kind,fuel|integer|min:1|max:1000000', 'full' => 'sometimes|boolean', 'note' => 'nullable|string|max:240', 'request_id' => 'required|uuid', 'record_expense' => 'sometimes|boolean', 'finance_wallet_id' => 'required_if:record_expense,1|integer|min:1', 'finance_category_id' => 'required_if:record_expense,1|integer|min:1', 'finance_request_id' => 'required_if:record_expense,1|uuid']);
                        $recordExpense = ! empty($data['record_expense']);
                        abort_if(! in_array($scope, ['personal', 'household'], true) && $recordExpense, 404);
                        $financeData = $data;
                        unset($data['record_expense'], $data['finance_wallet_id'], $data['finance_category_id'], $data['finance_request_id']);
                        abort_if(DB::table('tool_logs')->where('request_id', $data['request_id'])->exists(), 409);
                        if ($module === 'vehicles') {
                            $details = json_decode($row->details, true);
                            $logs = DB::table('tool_logs')->where('tool_record_id', $row->id)->orderBy('day')->orderBy('id')->lockForUpdate()->get(['day', 'odo']);
                            $previous = $logs->where('day', '<=', $data['day'])->groupBy('day')->last();
                            $next = $logs->where('day', '>', $data['day'])->groupBy('day')->first();
                            $previousOdo = $previous?->max('odo');
                            $nextOdo = $next?->min('odo');
                            abort_if($previousOdo !== null && (int) $data['odo'] < $previousOdo, 422, 'Số km thấp hơn nhật ký trước đó.');
                            abort_if($nextOdo !== null && (int) $data['odo'] > $nextOdo, 422, 'Số km cao hơn nhật ký sau đó.');
                            $details['odo'] = max((int) ($details['odo'] ?? 0), (int) $data['odo']);
                            $tools->rows()->where('id', $row->id)->update(['details' => json_encode($details), 'version' => $row->version + 1, 'updated_at' => now()]);
                        }
                        if ($module === 'bills') {
                            Maintenance::advance($row, $data);
                        }
                        $logId = DB::table('tool_logs')->insertGetId(['tool_record_id' => $row->id, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()] + $data);
                        if ($recordExpense) {
                            abort_if((int) $financeData['amount'] < 1, 422, 'Để ghi vào thu chi, chi phí phải lớn hơn 0.');
                            $book = Book::resolve($scope, $space);
                            abort_unless($book->enabled, 422, 'Hãy bật thu chi cho không gian này trước.');
                            $financeRequest = Request::create('/', 'POST', [
                                'wallet_id' => $financeData['finance_wallet_id'],
                                'category_id' => $financeData['finance_category_id'],
                                'amount' => $financeData['amount'],
                                'occurred_on' => $financeData['day'],
                                'kind' => 'expense',
                                'note' => mb_substr(trim(($row->name ?? 'Khoản tiện ích').' · '.($financeData['note'] ?? '')), 0, 240),
                                'request_id' => $financeData['finance_request_id'],
                            ]);
                            Entries::save($book, $financeRequest, null);
                            $transactionId = $book->rows('transactions')->where('request_id', strtolower($financeData['finance_request_id']))->value('id') ?? abort(500);
                            DB::table('tool_logs')->where('id', $logId)->update(['finance_book_id' => $book->id, 'finance_transaction_id' => $transactionId]);
                        }
                        break;
                    case 'tools.upload':
                        abort_unless($module === 'assets', 404);
                        abort_if(DB::table('tool_attachments')->where('tool_record_id', $row->id)->count() >= 5, 422);
                        $r->validate(['file' => 'required|file|mimetypes:application/pdf,image/jpeg,image/png|max:2048']);
                        $file = $r->file('file');
                        $mime = $file->getMimeType();
                        $path = $file->store('receipts', 'local');
                        try {
                            DB::table('tool_attachments')->insert(['tool_record_id' => $row->id, 'path' => $path, 'mime' => $mime, 'size' => $file->getSize(), 'created_at' => now(), 'updated_at' => now()]);
                        } catch (\Throwable $e) {
                            Storage::disk('local')->delete($path);
                            throw $e;
                        }
                        break;
                    default:abort(404);
                }

                return response()->noContent();
            });
            $result->headers->set('Cache-Control', 'private, no-store');

            return $result;
        } catch (QueryException) {
            abort(503, 'Không cập nhật được tiện ích.');
        }
    }

    private function ext(string $mime): string
    {
        return match ($mime) {
            'application/pdf' => 'pdf','image/png' => 'png',default => 'jpg'
        };
    }
}
