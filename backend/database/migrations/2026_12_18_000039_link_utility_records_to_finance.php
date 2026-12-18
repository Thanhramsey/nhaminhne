<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('transactions', 'transactions_book_id_id_unique')) {
            Schema::table('transactions', function (Blueprint $t) {
                $t->unique(['book_id', 'id'], 'transactions_book_id_id_unique');
            });
        }
        foreach (['tool_logs', 'purchase_batches', 'installment_payments'] as $table) {
            if (! Schema::hasColumn($table, 'finance_book_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('finance_book_id')->nullable());
            }
            if (! Schema::hasColumn($table, 'finance_transaction_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('finance_transaction_id')->nullable());
            }
            if (! Schema::hasForeignKey($table, $table.'_finance_link')) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->foreign(['finance_book_id', 'finance_transaction_id'], $table.'_finance_link')
                        ->references(['book_id', 'id'])->on('transactions')->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['installment_payments', 'purchase_batches', 'tool_logs'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                if (Schema::hasForeignKey($table, $table.'_finance_link')) {
                    $t->dropForeign($table.'_finance_link');
                }
                $columns = array_values(array_filter(['finance_book_id', 'finance_transaction_id'], fn ($column) => Schema::hasColumn($table, $column)));
                if ($columns) {
                    $t->dropColumn($columns);
                }
            });
        }
        if (Schema::hasIndex('transactions', 'transactions_book_id_id_unique')) {
            Schema::table('transactions', function (Blueprint $t) {
                $t->dropUnique('transactions_book_id_id_unique');
            });
        }
    }
};
