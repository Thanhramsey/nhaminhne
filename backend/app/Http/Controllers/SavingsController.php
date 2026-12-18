<?php

namespace App\Http\Controllers;

use App\Finance\Book;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class SavingsController
{
    public function __invoke(Request $r, string $scope, int $space)
    {
        try {
            $response = DB::transaction(function () use ($r, $scope, $space) {
                $book = Book::resolve($scope, $space);
                if (! $book->enabled) {
                    abort_unless($r->isMethodSafe(), 409, 'Sổ thu chi đang tắt.');

                    return response()->json(['enabled' => false]);
                }
                $query = $book->rows('savings_goals');
                $id = $r->route('id');
                $goal = $id ? (clone $query)->where('id', $id)->lockForUpdate()->first() : null;
                if ($id) {
                    abort_unless($goal, 404);
                }
                $balance = fn (int $goalId) => (int) $book->rows('savings_entries')->where('goal_id', $goalId)->selectRaw("COALESCE(SUM(CASE WHEN kind = 'deposit' THEN amount ELSE -CAST(amount AS SIGNED) END), 0) AS balance")->value('balance');
                if ($r->isMethodSafe()) {
                    $input = $r->validate(['q' => 'nullable|string|max:100', 'page' => 'sometimes|integer|min:1|max:100000']);
                    if ($goal) {
                        $entries = $book->rows('savings_entries')->where('goal_id', $id);
                        if (!empty($input['q'])) $entries->where('note', 'like', '%'.$input['q'].'%');
                        $page = $entries->orderByDesc('occurred_on')->orderByDesc('id')->paginate(12);
                        foreach ($page as $row) {
                            $row->amount = (string) $row->amount;
                        }

                        return response()->json(['enabled' => true, 'items' => $page->items(), 'count' => $page->total(), 'last_page' => $page->lastPage()]);
                    }
                    if (! empty($input['q'])) {
                        $query->where('name', 'like', '%'.$input['q'].'%');
                    }
                    $page = $query->orderByDesc('id')->paginate(24);
                    foreach ($page as $row) {
                        $row->target = (string) $row->target;
                        $row->balance = (string) $balance($row->id);
                        $row->entry_count = $book->rows('savings_entries')->where('goal_id', $row->id)->count();
                    }

                    return response()->json(['enabled' => true, 'items' => $page->items(), 'count' => $page->total(), 'last_page' => $page->lastPage()]);
                }
                abort_if($goal && $goal->closed, 409, 'Quỹ đã đóng.');
                Gate::authorize('participate', $book->role);
                $action = $r->route()->getName();
                if ($goal) {
                    $version = $r->validate(['version' => 'required|integer|min:1'])['version'];
                    abort_if((int) $version !== $goal->version, 409);
                }
                if ($action === 'savings.entry') {
                    $data = $r->validate(['kind' => 'required|in:deposit,withdraw', 'amount' => 'required|integer|min:1|max:999999999999', 'occurred_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.now('Asia/Ho_Chi_Minh')->toDateString(), 'note' => 'nullable|string|max:240', 'request_id' => 'required|uuid']);
                    if ($data['kind'] === 'withdraw') {
                        $book->write($goal->created_by);
                    }
                    abort_if($book->rows('savings_entries')->where('request_id', $data['request_id'])->exists(), 409);
                    abort_if($book->rows('savings_entries')->where('goal_id', $id)->count() >= 1000, 422, 'Quỹ đã đủ 1000 khoản ghi.');
                    $next = $balance($goal->id) + ($data['kind'] === 'deposit' ? 1 : -1) * (int) $data['amount'];
                    abort_if($next < 0 || $next > 999999999999, 422, 'Số dư quỹ phải từ 0 đến 999.999.999.999 đồng.');
                    $book->insert('savings_entries', ['goal_id' => $goal->id, 'created_by' => auth()->id()] + $data);
                    $query->where('id', $id)->update(['version' => $goal->version + 1, 'updated_at' => now()]);
                } elseif ($r->isMethod('delete')) {
                    $book->write($goal->created_by);
                    abort_if($book->rows('savings_entries')->where('goal_id', $id)->exists(), 409, 'Giữ lịch sử quỹ đã có khoản ghi.');
                    $query->where('id', $id)->delete();
                } else {
                    if ($goal) {
                        $book->write($goal->created_by);
                    }
                    $data = $r->validate(['name' => 'required|string|max:100', 'target' => 'required|integer|min:1|max:999999999999', 'target_on' => 'present|nullable|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31', 'note' => 'nullable|string|max:240']);
                    if ($goal) {
                        $query->where('id', $id)->update($data + ['version' => $goal->version + 1, 'updated_at' => now()]);
                    } else {
                        abort_if($query->count() >= 100, 422);
                        $id = $book->insert('savings_goals', ['created_by' => auth()->id()] + $data);
                    }
                }
                $book->audit($action, (int) $id);

                return response()->noContent();
            }, 3);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } catch (QueryException) {
            abort(503, 'Không cập nhật được quỹ.');
        }
    }
}
