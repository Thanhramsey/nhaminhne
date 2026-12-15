<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['savings_goals', 'private_debts'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->boolean('closed')->default(false));
        }
    }

    public function down(): void
    {
        foreach (['savings_goals', 'private_debts'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('closed'));
        }
    }
};
