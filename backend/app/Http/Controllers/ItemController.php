<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ItemController
{
    public function __invoke(Request $r, int $household)
    {
        try {
            $result = DB::transaction(function () use ($r, $household) {
                DB::table('households')->where('id', $household)->lockForUpdate()->first(['id']);
                $role = DB::table('household_members')->where('household_id', $household)->where('user_id', auth()->id())->lockForUpdate()->value('role') ?? abort(404);
                $rows = DB::table('household_items')->where('household_id', $household);
                $today = now('Asia/Ho_Chi_Minh')->toDateString();
                $active = DB::table('item_loans')->whereNull('returned_on');
                if ($r->isMethodSafe()) {
                    $input = $r->validate(['q' => 'nullable|string|max:100', 'room' => 'nullable|string|max:60', 'status' => 'nullable|in:all,home,lent,overdue', 'page' => 'sometimes|integer|min:1|max:100000']);
                    $rooms = (clone $rows)->distinct()->orderBy('room')->pluck('room');
                    if (! empty($input['q'])) {
                        $rows->where(function ($q) use ($input) {
                            foreach (['name', 'room', 'cabinet', 'compartment'] as $field) {
                                $q->orWhere($field, 'like', '%'.$input['q'].'%');
                            }
                        });
                    }
                    if (! empty($input['room'])) {
                        $rows->where('room', $input['room']);
                    }
                    $status = $input['status'] ?? 'all';
                    if ($status === 'home') {
                        $rows->whereNotIn('id', (clone $active)->select('household_item_id'));
                    }
                    if (in_array($status, ['lent', 'overdue'], true)) {
                        $loans = clone $active;
                        if ($status === 'overdue') {
                            $loans->where('due_on', '<', $today);
                        }
                        $rows->whereIn('id', $loans->select('household_item_id'));
                    }
                    $page = $rows->orderBy('name')->orderBy('id')->paginate(24);
                    $ids = collect($page->items())->pluck('id');
                    $history = DB::table('item_loans')->whereIn('household_item_id', $ids)->orderByDesc('id')->get()->groupBy('household_item_id');
                    foreach ($page as $row) {
                        $row->loans = $history->get($row->id, collect());
                        $row->loan = $row->loans->firstWhere('returned_on', null);
                    }

                    return response()->json(['items' => $page->items(), 'rooms' => $rooms, 'last_page' => $page->lastPage(), 'count' => $page->total(), 'today' => $today]);
                }
                Gate::authorize('participate', $role);
                $id = $r->route('id');
                $row = $id ? (clone $rows)->where('id', $id)->lockForUpdate()->first() : null;
                if ($id) {
                    abort_unless($row, 404);
                    $version = $r->validate(['version' => 'required|integer|min:1'])['version'];
                    abort_if((int) $version !== $row->version, 409);
                    Gate::authorize('write-finance', [$role, $row->created_by]);
                }
                $action = $r->route()->getName();
                $loan = $id ? DB::table('item_loans')->where('household_item_id', $id)->whereNull('returned_on')->first() : null;
                switch ($action) {
                    case 'items.create':
                    case 'items.change':
                        $data = $r->validate(['name' => 'required|string|max:100', 'room' => 'required|string|max:60', 'cabinet' => 'nullable|string|max:60', 'compartment' => 'nullable|string|max:60', 'note' => 'nullable|string|max:240']);
                        if ($row) {
                            $rows->where('id', $id)->update($data + ['version' => $row->version + 1, 'updated_at' => now()]);
                        } else {
                            abort_if($rows->count() >= 1000, 422);
                            $id = DB::table('household_items')->insertGetId(['household_id' => $household, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()] + $data);
                        }break;
                    case 'items.remove':
                        abort_if($loan, 409, 'Đồ đang cho mượn, cần nhận lại trước khi xóa.');
                        $rows->where('id', $id)->delete();
                        break;
                    case 'items.lend':
                        abort_if($loan, 409);
                        $data = $r->validate(['borrower' => 'required|string|max:100', 'lent_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.$today, 'due_on' => 'present|nullable|date_format:Y-m-d|after_or_equal:lent_on|before_or_equal:2099-12-31', 'note' => 'nullable|string|max:240']);
                        DB::table('item_loans')->insert(['household_item_id' => $id, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()] + $data);
                        $rows->where('id', $id)->update(['version' => $row->version + 1, 'updated_at' => now()]);
                        break;
                    case 'items.return':
                        abort_unless($loan, 409);
                        $data = $r->validate(['returned_on' => 'required|date_format:Y-m-d|after_or_equal:'.$loan->lent_on.'|before_or_equal:'.$today]);
                        DB::table('item_loans')->where('id', $loan->id)->update($data + ['updated_at' => now()]);
                        $rows->where('id', $id)->update(['version' => $row->version + 1, 'updated_at' => now()]);
                        break;
                    default:abort(404);
                }
                DB::table('audit_logs')->insert(['household_id' => $household, 'actor_id' => auth()->id(), 'action' => $action, 'subject_id' => $id, 'created_at' => now()]);

                return response()->noContent();
            }, 3);
            $result->headers->set('Cache-Control','private, no-store');

            return $result;
        } catch (QueryException) {
            abort(503,'Không cập nhật được đồ dùng.');
        }
    }
}
