<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class TripController
{
    public function __invoke(Request $r, int $household)
    {
        try {
            $response = DB::transaction(function () use ($r, $household) {
                DB::table('households')->where('id', $household)->lockForUpdate()->first(['id']);
                $user = auth()->id();
                $role = DB::table('household_members')->where('household_id', $household)->where('user_id', $user)->lockForUpdate()->value('role') ?? abort(404);
                $query = DB::table('trip_checklists')->where('household_id', $household);
                if ($r->isMethodSafe()) {
                    $data = $r->validate(['q' => 'nullable|string|max:100', 'page' => 'sometimes|integer|min:1|max:100000']);
                    if (! empty($data['q'])) {
                        $query->where(function ($q) use ($data) {
                            $q->where('name', 'like', '%'.$data['q'].'%')->orWhere('destination', 'like', '%'.$data['q'].'%');
                        });
                    }
                    $page = $query->orderByDesc('starts_on')->orderByDesc('id')->paginate(12);
                    foreach ($page as $row) {
                        $row->items = json_decode($row->items, true);
                    }

                    return response()->json(['items' => $page->items(), 'count' => $page->total(), 'last_page' => $page->lastPage()]);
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
                if ($action === 'trips.check') {
                    $data = $r->validate(['checked' => 'required|boolean']);
                    $items = json_decode($row->items, true);
                    $index = array_search($r->route('item'), array_column($items, 'id'), true);
                    abort_if($index === false, 404);
                    $items[$index]['checked'] = (bool) $data['checked'];
                    $query->where('id', $id)->update(['items' => json_encode($items), 'version' => $row->version + 1, 'updated_at' => now()]);
                } else {
                    if ($row) {
                        Gate::authorize('write-finance', [$role, $row->created_by]);
                    }
                    if ($action === 'trips.remove') {
                        $query->where('id', $id)->delete();
                    } else {
                        $data = $r->validate([
                            'name' => 'required|string|max:100',
                            'starts_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31',
                            'destination' => 'nullable|string|max:160', 'note' => 'nullable|string|max:500',
                            'items' => 'required|array|min:1|max:80',
                            'items.*' => 'required|array:id,text,checked',
                            'items.*.id' => 'required|uuid|distinct',
                            'items.*.text' => 'required|string|max:160',
                            'items.*.checked' => 'required|boolean',
                        ]);
                        foreach ($data['items'] as &$item) {
                            $item['checked'] = (bool) $item['checked'];
                        }
                        unset($item);
                        $data['items'] = json_encode($data['items']);
                        if ($row) {
                            $query->where('id', $id)->update($data + ['version' => $row->version + 1, 'updated_at' => now()]);
                        } else {
                            abort_if($query->count() >= 200, 422);
                            $id = DB::table('trip_checklists')->insertGetId(['household_id' => $household, 'created_by' => $user, 'created_at' => now(), 'updated_at' => now()] + $data);
                        }
                    }
                }
                DB::table('audit_logs')->insert(['household_id' => $household, 'actor_id' => $user, 'action' => $action, 'subject_id' => $id, 'created_at' => now()]);

                return response()->noContent();
            }, 3);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } catch (QueryException) {
            abort(503, 'Không cập nhật được checklist.');
        }
    }
}
