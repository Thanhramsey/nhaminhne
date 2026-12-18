<?php

namespace App\Http\Controllers;

use App\Finance\Book;
use App\Finance\Entries;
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
                    $page = $query->leftJoin('purchase_batches as batch', function ($join) use ($household) {
                        $join->on('batch.household_id', '=', 'purchase_prices.household_id')->on('batch.id', '=', 'purchase_prices.purchase_batch_id');
                    })->select('purchase_prices.*', 'batch.finance_transaction_id as linked_transaction_id')->whereNull('purchase_prices.voided_at')->orderByDesc('purchase_prices.purchased_on')->orderByDesc('purchase_prices.id')->paginate(30);

                    foreach ($page as $row) {
                        $row->finance_linked = $row->linked_transaction_id !== null;
                        unset($row->linked_transaction_id);
                        $row->previous = DB::table('purchase_prices')->where('household_id', $household)->whereNull('voided_at')->where('name', $row->name)->where('unit', $row->unit)->where(function ($q) use ($row) {
                            $q->where('purchased_on', '<', $row->purchased_on)->orWhere(function ($q) use ($row) {
                                $q->where('purchased_on', $row->purchased_on)->where('id', '<', $row->id);
                            });
                        })->orderByDesc('purchased_on')->orderByDesc('id')->first(['quantity', 'total', 'purchased_on', 'shop']);
                    }

                    return response()->json(['items' => $page->items(), 'last_page' => $page->lastPage(), 'count' => $page->total()]);
                }
                Gate::authorize('participate', $role);
                if ($r->isMethod('post') && $r->route('id')) {
                    $batch = DB::table('purchase_batches')->where('household_id', $household)->where('id', $r->route('id'))->lockForUpdate()->first() ?? abort(404);
                    Gate::authorize('write-finance', [$role, $batch->created_by]);
                    abort_if($batch->finance_transaction_id, 409, 'Hóa đơn này đã được ghi vào Thu chi.');
                    $input = $r->validate(['wallet_id' => 'required|integer|min:1', 'category_id' => 'required|integer|min:1', 'request_id' => 'required|uuid']);
                    $prices = DB::table('purchase_prices')->where('household_id', $household)->where('purchase_batch_id', $batch->id)->whereNull('voided_at');
                    $total = (int) $prices->sum('total');
                    $day = $prices->min('purchased_on');
                    abort_if($total < 1 || $total > 999999999999 || ! $day, 422);
                    $book = Book::resolve('household', $household);
                    abort_unless($book->enabled, 422, 'Thu chi chưa được bật cho hộ này.');
                    $book->write((int) $batch->created_by);
                    Entries::save($book, Request::create('/', 'POST', [
                        'wallet_id' => $input['wallet_id'], 'category_id' => $input['category_id'], 'amount' => $total,
                        'occurred_on' => $day, 'kind' => 'expense', 'note' => 'Mua sắm thực phẩm', 'request_id' => $input['request_id'],
                    ]), null);
                    $transactionId = $book->rows('transactions')->where('request_id', strtolower($input['request_id']))->value('id') ?? abort(500);
                    DB::table('purchase_batches')->where('household_id', $household)->where('id', $batch->id)->update(['finance_book_id' => $book->id, 'finance_transaction_id' => $transactionId, 'updated_at' => now()]);

                    return response()->noContent()->header('Cache-Control', 'private, no-store');
                }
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
                    'record_expense' => 'sometimes|boolean',
                    'finance_wallet_id' => 'required_if:record_expense,1|integer|min:1',
                    'finance_category_id' => 'required_if:record_expense,1|integer|min:1',
                    'finance_request_id' => 'required_if:record_expense,1|uuid',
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
                if (! empty($data['record_expense'])) {
                    $expenseTotal = array_sum(array_map(static fn ($item) => (int) $item['total'], $data['rows']));
                    abort_if($expenseTotal < 1 || $expenseTotal > 999999999999, 422, 'Tổng hóa đơn phải nằm trong giới hạn Thu chi.');
                    $book = Book::resolve('household', $household);
                    abort_unless($book->enabled, 422, 'Hãy bật Thu chi cho hộ này trước.');
                    $financeRequest = Request::create('/', 'POST', [
                        'wallet_id' => $data['finance_wallet_id'],
                        'category_id' => $data['finance_category_id'],
                        'amount' => $expenseTotal,
                        'occurred_on' => $data['purchased_on'],
                        'kind' => 'expense',
                        'note' => 'Mua sắm thực phẩm',
                        'request_id' => $data['finance_request_id'],
                    ]);
                    Entries::save($book, $financeRequest, null);
                    $transactionId = $book->rows('transactions')->where('request_id', strtolower($data['finance_request_id']))->value('id') ?? abort(500);
                    DB::table('purchase_batches')->where('household_id', $household)->where('id', $batch)->update(['finance_book_id' => $book->id, 'finance_transaction_id' => $transactionId, 'updated_at' => now()]);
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
