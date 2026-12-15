<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $t) {
            $t->index(['book_id', 'wallet_id', 'kind', 'amount'], 'transactions_balance_cover');
            $t->index(['book_id', 'occurred_on', 'kind', 'category_id', 'amount'], 'transactions_report_cover');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $t) {
            $t->dropIndex('transactions_balance_cover');
            $t->dropIndex('transactions_report_cover');
        });
    }
};
