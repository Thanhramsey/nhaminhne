<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class PriceController
{
    public function __invoke(Request $r, int $household)
    {
        try {
            $result = DB::transaction(function () use ($r, $household) {
                DB::table('households')->where('id', $household)->lockForUpdate()->first(['id']);
                $role = DB::table('household_members')->where('household_id', $household)->where('user_id', auth()->id())->lockForUpdate()->value('role') ?? abort(404);
                $query = DB::table('purchase_prices')->where('household_id', $household);
                if ($r->isMethodSafe()) {
                    $data = $r->validate(['name' => 'sometimes|nullable|string|max:80', 'unit' => 'sometimes|nullable|in:g,ml,quả,củ,bó,phần,miếng,thìa', 'page' => 'sometimes|integer|min:1|max:100000']);
                    if (! empty($data['name'])) {
                        $query->where('name', 'like', '%'.addcslashes($data['name'], '%_\\').'%');
                    }
                    if (! empty($data['unit'])) {
                        $query->where('unit', $data['unit']);
                    }
                    $page = $query->whereNull('voided_at')->orderByDesc('purchased_on')->orderByDesc('id')->paginate(30);

                    foreach ($page as $row) {
                        $row->previous = DB::table('purchase_prices')->where('household_id', $household)->whereNull('voided_at')->where('name', $row->name)->where('unit', $row->unit)->where(function ($q) use ($row) {
                            $q->where('purchased_on', '<', $row->purchased_on)->orWhere(function ($q) use ($row) {
                                $q->where('purchased_on', $row->purchased_on)->where('id', '<', $row->id);
                            });
                        })->orderByDesc('purchased_on')->orderByDesc('id')->first(['quantity', 'total', 'purchased_on', 'shop']);
                    }

                    return response()->json(['items' => $page->items(), 'last_page' => $page->lastPage(), 'count' => $page->total()]);
                }
                Gate::authorize('participate', $role);
                if ($r->isMethod('delete')) {
                    $id = (int) $r->route('id');
                    $row = (clone $query)->where('id', $id)->first() ?? abort(404);
                    Gate::authorize('write-finance', [$role, $row->created_by]);
                    abort_if($row->voided_at, 409);
                    $query->where('id', $id)->update(['voided_at' => now(), 'updated_at' => now()]);
                    // Voiding history never changes a lot which may already have been used.
                    $this->audit($household, 'price.void', $id);

                    return response()->noContent();
                }
                $data = $r->validate([
                    'request_id' => 'required|uuid', 'image_hash' => ['nullable', 'string', 'regex:/\A[0-9a-f]{64}\z/'],
                    'shop' => 'nullable|string|max:100',
                    'purchased_on' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.now('Asia/Ho_Chi_Minh')->toDateString(),
                    'rows' => 'required|array|list|min:1|max:60',
                    'rows.*' => 'array:name,quantity,unit,total,add_to_pantry,expires_on,location',
                    'rows.*.name' => 'required|string|max:80',
                    'rows.*.quantity' => 'required|integer|min:1|max:1000000',
                    'rows.*.unit' => 'required|in:g,ml,quả,củ,bó,phần,miếng,thìa',
                    'rows.*.total' => ['required', 'integer', 'min:1', 'max:999999999999', 'regex:/\A[1-9][0-9]{0,11}\z/'],
                    'rows.*.add_to_pantry' => 'required|boolean',
                    'rows.*.expires_on' => 'present|nullable|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2099-12-31',
                    'rows.*.location' => 'required|in:fridge,freezer,shelf',
                ]);
                $batches = DB::table('purchase_batches')->where('household_id', $household);
                abort_if((clone $batches)->where('request_id', $data['request_id'])->exists(), 409);
                if (! empty($data['image_hash'])) {
                    abort_if((clone $batches)->where('image_hash', $data['image_hash'])->exists(), 409);
                }
                $count = count(array_filter($data['rows'], fn ($item) => $item['add_to_pantry']));
                abort_if(DB::table('pantry_items')->where('household_id', $household)->count() + $count > 500, 422);
                $batch = DB::table('purchase_batches')->insertGetId(['household_id' => $household, 'created_by' => auth()->id(), 'request_id' => $data['request_id'], 'image_hash' => $data['image_hash'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
                foreach ($data['rows'] as $item) {
                    $lot = null;
                    if ($item['add_to_pantry']) {
                        $lot = DB::table('pantry_items')->insertGetId(['household_id' => $household, 'created_by' => auth()->id(), 'name' => $item['name'], 'quantity' => $item['quantity'], 'unit' => $item['unit'], 'location' => $item['location'], 'expires_on' => $item['expires_on'], 'created_at' => now(), 'updated_at' => now()]);
                    }
                    DB::table('purchase_prices')->insert(['household_id' => $household, 'purchase_batch_id' => $batch, 'created_by' => auth()->id(), 'pantry_item_id' => $lot, 'name' => $item['name'], 'quantity' => $item['quantity'], 'unit' => $item['unit'], 'total' => $item['total'], 'purchased_on' => $data['purchased_on'], 'shop' => $data['shop'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
                }
                $this->audit($household, 'price.import', $batch);

                return response()->json(['saved' => count($data['rows']), 'lots' => $count], 201);
            }, 3);
            $result->headers->set('Cache-Control', 'private, no-store');

            return $result;
        } catch (QueryException) {
            abort(503, 'Không lưu được lịch sử mua.');
        }
    }

    private function audit(int $household, string $action, int $id): void
    {
        DB::table('audit_logs')->insert(['household_id' => $household, 'actor_id' => auth()->id(), 'action' => $action, 'subject_id' => $id, 'created_at' => now()]);
    }
}
