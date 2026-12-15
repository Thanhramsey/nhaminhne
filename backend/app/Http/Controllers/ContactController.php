<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ContactController
{
    public function __invoke(Request $r, int $household)
    {
        try {
            $response = DB::transaction(function () use ($r, $household) {
                DB::table('households')->where('id', $household)->lockForUpdate()->first(['id']);
                $user = auth()->id();
                $role = DB::table('household_members')->where('household_id', $household)->where('user_id', $user)->lockForUpdate()->value('role') ?? abort(404);
                $query = DB::table('contacts')->where('household_id', $household)->where(function ($q) use ($user) {
                    $q->where('visibility', 'household')->orWhere('created_by', $user);
                });
                if ($r->isMethodSafe()) {
                    $input = $r->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|in:repair,garage,shop,service,other', 'visibility' => 'nullable|in:private,household', 'page' => 'sometimes|integer|min:1|max:100000']);
                    if (! empty($input['q'])) {
                        $query->where(function ($q) use ($input) {
                            foreach (['name', 'organization', 'phone', 'address', 'note'] as $field) {
                                $q->orWhere($field, 'like', '%'.$input['q'].'%');
                            }
                        });
                    }
                    foreach (['category', 'visibility'] as $field) {
                        if (! empty($input[$field])) {
                            $query->where($field, $input[$field]);
                        }
                    }
                    $page = $query->orderBy('name')->orderBy('id')->paginate(24);

                    return response()->json(['items' => $page->items(), 'count' => $page->total(), 'last_page' => $page->lastPage()]);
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
                    $data = $r->validate([
                        'name' => 'required|string|max:100', 'category' => 'required|in:repair,garage,shop,service,other',
                        'visibility' => 'required|in:private,household',
                        'organization' => 'nullable|string|max:100', 'address' => 'nullable|string|max:240', 'note' => 'nullable|string|max:500',
                        'phone' => ['nullable', 'string', 'max:30', 'regex:/\A\+?[0-9][0-9 ().-]{4,28}[0-9]\z/'],
                        'email' => 'nullable|email|max:100', 'website' => 'nullable|url:http,https|max:250',
                    ]);
                    // Only the author controls whether their contact is shared.
                    if ($row && $row->visibility !== $data['visibility']) {
                        abort_unless($row->created_by === $user, 403);
                    }
                    if ($row) {
                        $query->where('id', $id)->update($data + ['version' => $row->version + 1, 'updated_at' => now()]);
                    } else {
                        abort_if(DB::table('contacts')->where('household_id', $household)->count() >= 1000, 422);
                        $id = DB::table('contacts')->insertGetId(['household_id' => $household, 'created_by' => $user, 'created_at' => now(), 'updated_at' => now()] + $data);
                    }
                }
                DB::table('audit_logs')->insert(['household_id' => $household, 'actor_id' => $user, 'action' => $r->route()->getName(), 'subject_id' => $id, 'created_at' => now()]);

                return response()->noContent();
            }, 3);
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        } catch (QueryException) {
            abort(503,'Không cập nhật được sổ tay.');
        }
    }
}
