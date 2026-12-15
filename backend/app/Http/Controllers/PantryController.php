<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable as Day;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class PantryController
{
    public function __invoke(Request $r, int $household)
    {
        try {
            $result = DB::transaction(function () use ($r, $household) {
                DB::table('households')->where('id', $household)->lockForUpdate()->first(['id']);
                $role = DB::table('household_members')->where('household_id', $household)->where('user_id', auth()->id())->lockForUpdate()->value('role') ?? abort(404);
                $query = DB::table('pantry_items')->where('household_id', $household);
                $today = now('Asia/Ho_Chi_Minh')->toDateString();
                if ($r->isMethodSafe()) {
                    $items = $query->orderByRaw('expires_on IS NULL')->orderBy('expires_on')->orderBy('id')->get();
                    foreach ($items as $item) {
                        $item->status = $item->quantity === 0 ? 'empty' : (! $item->expires_on ? 'undated' : ($item->expires_on < $today ? 'expired' : ($item->expires_on <= Day::parse($today)->addDays(3)->toDateString() ? 'soon' : 'fresh')));
                    }

                    return response()->json(['items' => $items, 'today' => $today]);
                }
                Gate::authorize('participate', $role);
                $id = $r->route('id');
                $row = $id ? (clone $query)->where('id', $id)->lockForUpdate()->first() : null;
                if ($id) {
                    abort_unless($row, 404);
                    $version = $r->validate(['version' => 'required|integer|min:1'])['version'];
                    abort_if((int) $version !== $row->version, 409);
                }
                $action = $r->route()->getName();
                if ($r->isMethod('delete')) {
                    $query->where('id', $id)->delete();
                    if ($row->event_id) {
                        DB::table('events')->where('id', $row->event_id)->delete();
                    }
                } else {
                    if ($action === 'pantry.consume') {
                        $used = $r->validate(['quantity' => 'required|integer|min:1|max:1000000'])['quantity'];
                        abort_if((int) $used > $row->quantity, 422, 'Lượng dùng lớn hơn lượng còn.');
                        $data = ['quantity' => $row->quantity - (int) $used];
                    } else {
                        $data = $r->validate(['name' => 'required|string|max:80', 'quantity' => 'required|integer|min:0|max:1000000', 'unit' => 'required|in:g,ml,quả,củ,bó,phần,miếng,thìa', 'expires_on' => 'present|nullable|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31', 'location' => 'required|in:fridge,freezer,shelf', 'note' => 'nullable|string|max:240', 'remind' => 'required|boolean']);
                    }
                    $event = $row?->event_id;
                    if ($action !== 'pantry.consume') {
                        // Update the existing event in place to preserve read/done state when unchanged.
                        $remind = (bool) $data['remind'];
                        unset($data['remind']);
                        if ($remind && $data['expires_on'] && $data['quantity'] > 0) {
                            $fields = ['household_id' => $household, 'created_by' => $row?->created_by ?? auth()->id(), 'title' => 'Kiểm tra hạn · '.$data['name'], 'starts_on' => $data['expires_on'], 'recurrence' => 'once', 'leap_policy' => 'regular', 'missing_policy' => 'last', 'lead_days' => 3, 'updated_at' => now()];
                            if ($event) {
                                if ($row->expires_on !== $data['expires_on']) {
                                    DB::table('reminder_states')->where('event_id', $event)->delete();
                                    DB::table('inbox_items')->where('event_id', $event)->delete();
                                }
                                DB::table('events')->where('id', $event)->update($fields);
                            } else {
                                $event = DB::table('events')->insertGetId($fields + ['created_at' => now()]);
                            }
                        } elseif ($event) {
                            DB::table('events')->where('id', $event)->delete();
                            $event = null;
                        }
                    } elseif (! $data['quantity'] && $event) {
                        DB::table('events')->where('id', $event)->delete();
                        $event = null;
                    }
                    $data['event_id'] = $event;
                    $data['updated_at'] = now();
                    if ($row) {
                        $query->where('id', $id)->update($data + ['version' => $row->version + 1]);
                    } else {
                        abort_if($query->count() >= 500, 422);
                        $id = DB::table('pantry_items')->insertGetId(['household_id' => $household, 'created_by' => auth()->id(), 'created_at' => now()] + $data);
                    }
                }
                DB::table('audit_logs')->insert(['actor_id' => auth()->id(), 'household_id' => $household, 'action' => $action, 'subject_id' => $id, 'created_at' => now()]);

                return response()->noContent();
            }, 3);
            $result->headers->set('Cache-Control', 'private, no-store');

            return $result;
        } catch (QueryException) {
            abort(503, 'Không cập nhật được tủ lạnh.');
        }
    }
}
