<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Calendar\AutomaticCountdowns;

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
                    $input = $r->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|in:all,upcoming,past', 'source' => 'nullable|in:all,manual,automatic,birthday,anniversary,holiday,event', 'page' => 'sometimes|integer|min:1|max:100000']);
                    $today = CarbonImmutable::today('Asia/Ho_Chi_Minh');
                    $status = $input['status'] ?? 'upcoming';
                    $manual = $query->orderBy('id')->get()->map(function ($row) use ($today) {
                        $row->days = (int) $today->diffInDays(CarbonImmutable::parse($row->target_on, 'Asia/Ho_Chi_Minh')->startOfDay(), false);
                        return (array) $row + ['automatic' => false, 'source' => 'Tự thêm'];
                    });
                    $keys = $manual->mapWithKeys(fn ($m) => [mb_strtolower(trim($m['name'])).'|'.$m['target_on'] => true]);
                    $automatic = collect(AutomaticCountdowns::items($household, $today->toDateString()))
                        ->reject(fn ($m) => $keys->has(mb_strtolower(trim($m['name'])).'|'.$m['target_on']));
                    $source = $input['source'] ?? 'all';
                    $rows = $manual->concat($automatic)->filter(fn ($m) =>
                        ($status === 'all' || ($status === 'past' ? $m['days'] < 0 : $m['days'] >= 0)) &&
                        ($source === 'all' || ($source === 'manual' ? !$m['automatic'] : ($source === 'automatic' ? $m['automatic'] : $m['automatic'] && $m['category'] === $source))) &&
                        (empty($input['q']) || mb_stripos($m['name'].' '.$m['source'], $input['q']) !== false))
                        ->sort(function ($a, $b) use ($status) { return ($status === 'past' ? strcmp($b['target_on'], $a['target_on']) : strcmp($a['target_on'], $b['target_on'])) ?: strcmp((string) $a['id'], (string) $b['id']); })->values();
                    $page = $input['page'] ?? 1;
                    return response()->json(['items' => $rows->slice(($page - 1) * 12, 12)->values(), 'count' => $rows->count(),
                        'last_page' => max(1, (int) ceil($rows->count() / 12)), 'today' => $today->toDateString(), 'automatic_count' => $automatic->count()]);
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
