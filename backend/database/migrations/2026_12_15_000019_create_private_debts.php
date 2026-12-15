<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('private_debts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('finance_books');
            $t->string('counterparty', 100);
            $t->enum('direction', ['lend', 'borrow']);
            $t->unsignedBigInteger('principal');
            $t->date('started_on');
            $t->date('due_on')->nullable();
            $t->string('note', 240)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['book_id', 'id']);
            $t->index(['book_id', 'due_on', 'id']);
        });
        Schema::create('debt_payments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('book_id');
            $t->unsignedBigInteger('debt_id');
            $t->foreign(['book_id', 'debt_id'])->references(['book_id', 'id'])->on('private_debts');
            $t->unsignedBigInteger('amount');
            $t->date('paid_on');
            $t->string('note', 240)->nullable();
            $t->uuid('request_id');
            $t->timestamp('voided_at')->nullable();
            $t->timestamps();
            $t->unique(['book_id', 'request_id']);
            $t->index(['book_id', 'debt_id', 'paid_on', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debt_payments');
        Schema::dropIfExists('private_debts');
    }
};
