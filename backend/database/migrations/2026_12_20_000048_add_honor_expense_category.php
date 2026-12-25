<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('finance_books')->select('id')->orderBy('id')->chunkById(100, function ($books) {
            foreach ($books as $book) {
                DB::transaction(function () use ($book) {
                    DB::table('finance_books')->where('id', $book->id)->lockForUpdate()->first(['id']);
                    // Preserve categories already present, including ones intentionally archived.
                    $exists = DB::table('expense_categories')->where('book_id', $book->id)
                        ->where('kind', 'expense')->whereIn('name', ['Hiếu hỉ', 'Hiếu hỷ'])->exists();
                    if (! $exists) {
                        DB::table('expense_categories')->insert([
                            'book_id' => $book->id, 'kind' => 'expense', 'name' => 'Hiếu hỉ',
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                });
            }
        });
    }

    public function down(): void
    {
        // A category may already be used by transactions. Never delete financial history on rollback.
    }
};
