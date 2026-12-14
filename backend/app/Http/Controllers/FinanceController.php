<?php

namespace App\Http\Controllers;

use App\Finance\Book;
use App\Finance\Categories;
use App\Finance\Entries;
use App\Finance\Report;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController
{
    public function __invoke(Request $request, string $scope, int $space)
    {
        try {
            $result = DB::transaction(function () use ($request, $scope, $space) {
                $action = $request->route()->getName();
                $book = Book::resolve($scope, $space, $action === 'finance.toggle');
                if ($action === 'finance.toggle') {
                    $book->toggle((bool) $request->validate(['enabled' => 'required|boolean'])['enabled']);

                    return response()->noContent();
                }
                if (! $book->enabled) {
                    abort_unless($action === 'finance.show', 404);

                    return response()->json(['enabled' => false]);
                }
                switch ($action) {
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
                        Entries::save($book, $request, $request->route('id'));
                        break;
                    case 'finance.export':
                        $book->manage();

                        return (new Report($book, $request))->download($request->route('format'));
                    default:abort(404);
                }

                return response()->noContent();
            });
            $result->headers->set('Cache-Control', 'private, no-store');

            return $result;
        } catch (QueryException) {
            // Never send SQL bindings (notes or amounts) to the exception log.
            abort(503, 'Không thể xử lý sổ thu chi.');
        }
    }

    private function add(Book $book, string $table, array $data): void
    {
        abort_if($book->rows($table)->where('kind', $data['kind'])->where('name', $data['name'])->exists(), 409);
        $id = $book->insert($table, $data);
        $book->audit('add.'.$table, $id);
    }
}
