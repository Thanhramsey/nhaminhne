<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installment_payments', fn (Blueprint $t) => $t->date('paid_on')->nullable()->change());
    }

    public function down(): void
    {
        if (DB::table('installment_payments')->whereNull('paid_on')->exists()) {
            throw new RuntimeException('Lịch sử chưa rõ ngày: không rollback để tránh mất ý nghĩa dữ liệu.');
        }
        Schema::table('installment_payments', fn (Blueprint $t) => $t->date('paid_on')->nullable(false)->change());
    }
};
