<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_transaction_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('finance_books');
            $t->unsignedBigInteger('transaction_id');
            $t->string('path')->unique();
            $t->timestamp('created_at');
            $t->foreign(['book_id', 'transaction_id'], 'finance_photo_transaction_fk')->references(['book_id', 'id'])->on('transactions')->cascadeOnDelete();
            $t->index(['book_id', 'transaction_id', 'id'], 'finance_photo_scope');
        });
    }

    public function down(): void
    {
        if (DB::table('finance_transaction_photos')->exists()) throw new RuntimeException('Không rollback khi còn ảnh giao dịch.');
        Schema::dropIfExists('finance_transaction_photos');
    }
};
