<?php

namespace App\Http\Controllers;

use App\Finance\Book;
use App\Finance\Categories;
use App\Finance\Entries;
use App\Finance\Report;
use App\Finance\TransactionPhotos;
use App\Finance\TransactionVideos;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FinanceController
{
    public function __invoke(Request $request, string $scope, int $space)
    {
        $createdPhotos = $removedPhotos = [];
        try {
            $result = DB::transaction(function () use ($request, $scope, $space, &$createdPhotos, &$removedPhotos) {
                $action = $request->route()->getName();
                $book = Book::resolve($scope, $space, $action === 'finance.toggle');
                if ($action === 'finance.toggle') {
                    $book->toggle((bool) $request->validate(['enabled' => 'required|boolean'])['enabled']);

                    return response()->noContent();
                }
                if (! $book->enabled) {
                    abort_unless(in_array($action, ['finance.show', 'finance.home-summary'], true), 404);

                    return response()->json(['enabled' => false]);
                }
                switch ($action) {
                    case 'finance.media-upload':
                        return response()->json(TransactionVideos::append($book, $request));
                    case 'finance.photo':
                        $entry = $book->rows('transactions')->where('id', $request->route('id'))->where('kind', '!=', 'received')->first(['id']) ?? abort(404);
                        $photo = $book->rows('finance_transaction_photos')->where('transaction_id', $entry->id)->where('id', $request->route('photo'))->first(['path', 'mime']) ?? abort(404);
                        abort_unless(Storage::disk('local')->exists($photo->path), 404);
                        $extension = TransactionVideos::MIMES[$photo->mime] ?? 'jpg';
                        $headers = ['Content-Type' => $photo->mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

                        return $request->boolean('download')
                            ? response()->download(Storage::disk('local')->path($photo->path), 'tep-giao-dich.'.$extension, $headers)
                            : response()->file(Storage::disk('local')->path($photo->path), $headers);
                    case 'finance.home-summary':
                        $clock = now('Asia/Ho_Chi_Minh');
                        $today = $clock->toDateString();
                        $yesterday = $clock->copy()->subDay()->toDateString();
                        $month = substr($today, 0, 7).'-01';
                        $query = $book->rows('transactions')->whereBetween('occurred_on', [min($month, $yesterday), $today])->whereIn('kind', ['income', 'expense']);
                        foreach (['today' => [$today, $today], 'yesterday' => [$yesterday, $yesterday], 'month' => [$month, $today]] as $period => [$start, $end]) {
                            foreach (['income', 'expense'] as $kind) {
                                $query->selectRaw("COALESCE(SUM(CASE WHEN occurred_on BETWEEN ? AND ? AND kind = ? THEN amount ELSE 0 END), 0) AS {$kind}_{$period}", [$start, $end, $kind]);
                            }
                        }
                        $totals = (array) $query->first();
                        foreach ($totals as $key => $value) $totals[$key] = (string) $value;

                        return response()->json(['enabled' => true, 'today' => $today, 'month_from' => $month] + $totals);
                    case 'finance.link-options':
                        $book->write();

                        return response()->json([
                            'wallets' => $book->rows('wallets')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']),
                            'categories' => $book->rows('expense_categories')->whereNull('deleted_at')->where('kind', 'expense')->orderBy('name')->get(['id', 'name']),
                        ]);
                    case 'finance.show':
                        return response()->json(['enabled' => true] + (new Report($book, $request))->data());
                    case 'finance.sync':
                        $book->write();

                        return response()->json(['more' => Entries::sync($book)]);
                    case 'finance.wallet':
                        $book->manage();
                        $data = $request->validate(['name' => 'required|string|max:60', 'kind' => 'required|in:cash,account', 'opening' => ['required', 'integer', 'regex:/\A-?[0-9]{1,12}\z/']]);
                        $this->add($book, 'wallets', $data);
                        break;
                    case 'finance.wallet.change':
                    case 'finance.wallet.delete':
                    case 'finance.wallet.restore':
                        $book->manage();
                        $wallet = $book->rows('wallets')->where('id', $request->route('id'))->lockForUpdate()->first() ?? abort(404);
                        $data = $request->validate(['version' => 'required|integer|min:1']);
                        abort_if((int) $data['version'] !== $wallet->version, 409);
                        if ($action === 'finance.wallet.change') {
                            abort_if($wallet->deleted_at, 404);
                            $data = $request->validate(['name' => 'required|string|max:60', 'kind' => 'required|in:cash,account']);
                            abort_if($book->rows('wallets')->whereNull('deleted_at')->where('kind', $data['kind'])->where('name', trim($data['name']))->where('id', '!=', $wallet->id)->exists(), 409);
                            $book->rows('wallets')->where('id', $wallet->id)->update(['name' => trim($data['name']), 'kind' => $data['kind'], 'version' => $wallet->version + 1, 'updated_at' => now()]);
                        } elseif ($action === 'finance.wallet.delete') {
                            abort_if($wallet->deleted_at, 404);
                            $book->rows('wallets')->where('id', $wallet->id)->update(['deleted_at' => now(), 'version' => $wallet->version + 1, 'updated_at' => now()]);
                            $book->rows('recurring_transactions')->where('wallet_id', $wallet->id)->whereNotNull('next_on')->update(['next_on' => null, 'updated_at' => now()]);
                        } else {
                            abort_unless($wallet->deleted_at, 409);
                            $book->rows('wallets')->where('id', $wallet->id)->update(['deleted_at' => null, 'version' => $wallet->version + 1, 'updated_at' => now()]);
                        }
                        $book->audit(match ($action) {
                            'finance.wallet.change' => 'wallet.rename',
                            'finance.wallet.delete' => 'wallet.archive',
                            default => 'wallet.restore',
                        }, (int) $wallet->id);
                        break;
                    case 'finance.presets':
                        $book->manage();
                        Categories::add($book);
                        $book->audit('categories.presets');
                        break;
                    case 'finance.category':
                        $book->manage();
                        $data = $request->validate(['name' => 'required|string|max:60', 'kind' => 'required|in:income,expense']);
                        $this->add($book, 'expense_categories', $data);
                        break;
                    case 'finance.category.change':
                    case 'finance.category.delete':
                    case 'finance.category.restore':
                        $book->manage();
                        $category = $book->rows('expense_categories')->where('id', $request->route('id'))->lockForUpdate()->first() ?? abort(404);
                        $data = $request->validate(['version' => 'required|integer|min:1']);
                        abort_if((int) $data['version'] !== $category->version, 409);
                        if ($action === 'finance.category.change') {
                            abort_if($category->deleted_at, 404);
                            $name = $request->validate(['name' => 'required|string|max:60'])['name'];
                            abort_if($book->rows('expense_categories')->where('kind', $category->kind)->where('name', trim($name))->where('id', '!=', $category->id)->exists(), 409);
                            $book->rows('expense_categories')->where('id', $category->id)->update(['name' => trim($name), 'version' => $category->version + 1, 'updated_at' => now()]);
                        } elseif ($action === 'finance.category.delete') {
                            abort_if($category->deleted_at, 404);
                            $book->rows('expense_categories')->where('id', $category->id)->update(['deleted_at' => now(), 'version' => $category->version + 1, 'updated_at' => now()]);
                        } else {
                            abort_unless($category->deleted_at, 409);
                            $book->rows('expense_categories')->where('id', $category->id)->update(['deleted_at' => null, 'version' => $category->version + 1, 'updated_at' => now()]);
                        }
                        $book->audit(match ($action) {
                            'finance.category.change' => 'category.rename',
                            'finance.category.delete' => 'category.delete',
                            default => 'category.restore',
                        }, (int) $category->id);
                        break;
                    case 'finance.budget':
                        $book->manage();
                        $data = $request->validate(['month' => 'required|date_format:Y-m-01|after_or_equal:2000-01-01|before_or_equal:2099-12-01', 'amount' => Entries::AMOUNT]);
                        $book->rows('budgets')->upsert([['book_id' => $book->id, 'updated_at' => now(), 'created_at' => now()] + $data], ['book_id', 'month'], ['amount', 'updated_at']);
                        $book->audit('budget');
                        break;
                    case 'finance.stop':
                        $rule = $book->rows('recurring_transactions')->where('id', $request->route('id'))->first();
                        abort_unless($rule, 404);
                        $book->write($rule->created_by);
                        $book->rows('recurring_transactions')->where('id', $rule->id)->update(['next_on' => null, 'updated_at' => now()]);
                        $book->audit('stop', $rule->id);
                        break;
                    case 'finance.create':
                    case 'finance.change':
                        Entries::save($book, $request, $request->route('id'), $createdPhotos, $removedPhotos);
                        break;
                    case 'finance.export':
                        $book->manage();

                        return (new Report($book, $request))->download($request->route('format'));
                    default:abort(404);
                }

                return response()->noContent();
            });
            TransactionPhotos::cleanup($removedPhotos);
            $result->headers->set('Cache-Control', 'private, no-store');

            return $result;
        } catch (\Throwable $e) {
            TransactionPhotos::cleanup($createdPhotos);
            // Never send SQL bindings (notes or amounts) to the exception log.
            if ($e instanceof QueryException) abort(503, 'Không thể xử lý sổ thu chi.');
            throw $e;
        }
    }

    private function add(Book $book, string $table, array $data): void
    {
        abort_if($book->rows($table)->where('kind', $data['kind'])->where('name', $data['name'])->exists(), 409);
        $id = $book->insert($table, $data);
        $book->audit('add.'.$table, $id);
    }
}
