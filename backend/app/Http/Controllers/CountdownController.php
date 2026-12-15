<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CountdownController
{
    public function __invoke(Request $r, int $household)
    {
        try {
            $response = DB::transaction(function () use ($r, $household) {
                DB::table('households')->where('id', $household)->lockForUpdate()->first(['id']);
                $user = auth()->id();
                $role = DB::table('household_members')->where('household_id', $household)->where('user_id', $user)->lockForUpdate()->value('role') ?? abort(404);
                $query = DB::table('countdowns')->where('household_id', $household);
                if ($r->isMethodSafe()) {
                    $input = $r->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|in:all,upcoming,past', 'page' => 'sometimes|integer|min:1|max:100000']);
                    $today = CarbonImmutable::today('Asia/Ho_Chi_Minh');
                    $status = $input['status'] ?? 'upcoming';
                    if ($status !== 'all') {
                        $query->where('target_on', $status === 'past' ? '<' : '>=', $today->toDateString());
                    }
                    if (! empty($input['q'])) {
                        $query->where('name', 'like', '%'.$input['q'].'%');
                    }
                    $page = $query->orderBy('target_on', $status === 'past' ? 'desc' : 'asc')->orderBy('id')->paginate(24);
                    foreach ($page as $row) {
                        $row->days = (int) $today->diffInDays(CarbonImmutable::parse($row->target_on, 'Asia/Ho_Chi_Minh')->startOfDay(), false);
                    }

                    return response()->json(['items' => $page->items(), 'count' => $page->total(), 'last_page' => $page->lastPage(), 'today' => $today->toDateString()]);
                }
                Gate::authorize('participate', $role);
                $id = $r->route('id');
                $row = $id ? (clone $query)->where('id', $id)->lockForUpdate()->first() : null;
                if ($id) {
                    abort_unless($row, 404);
                    Gate::authorize('write-finance', [$role, $row->created_by]);
                    $version = $r->validate(['version' => 'required|integer|min:1'])['version'];
                    abort_if((int) $version !== $row->version, 409);
                }
                if ($r->isMethod('delete')) {
                    $query->where('id', $id)->delete();
                } else {
                    $data = $r->validate(['name' => 'required|string|max:100', 'target_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31', 'category' => 'required|in:celebration,travel,goal,other', 'note' => 'nullable|string|max:500']);
                    if ($row) {
                        $query->where('id', $id)->update($data + ['version' => $row->version + 1, 'updated_at' => now()]);
                    } else {
                        abort_if($query->count() >= 500, 422);
                        $id = DB::table('countdowns')->insertGetId(['household_id' => $household, 'created_by' => $user, 'created_at' => now(), 'updated_at' => now()] + $data);
                    }
                }
                DB::table('audit_logs')->insert(['household_id' => $household, 'actor_id' => $user, 'action' => $r->route()->getName(), 'subject_id' => $id, 'created_at' => now()]);

                return response()->noContent();
            }, 3);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } catch (QueryException) {
            abort(503, 'Không cập nhật được ngày quan trọng.');
        }
    }
}
