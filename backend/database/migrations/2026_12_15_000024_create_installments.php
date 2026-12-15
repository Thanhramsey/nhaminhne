<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installment_contracts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('finance_books');
            $t->foreignId('created_by')->constrained('users');
            $t->string('name', 100);
            $t->string('provider', 100)->nullable();
            $t->unsignedBigInteger('principal');
            $t->unsignedBigInteger('total');
            $t->unsignedSmallInteger('terms');
            $t->date('first_due_on');
            $t->unsignedBigInteger('monthly_amount')->nullable();
            $t->string('note', 240)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->boolean('closed')->default(false);
            $t->timestamps();
            $t->unique(['book_id', 'id']);
            $t->index(['book_id', 'first_due_on', 'id']);
        });
        Schema::create('installment_periods', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('book_id');
            $t->unsignedBigInteger('contract_id');
            $t->foreign(['book_id', 'contract_id'])->references(['book_id', 'id'])->on('installment_contracts');
            $t->unsignedSmallInteger('sequence');
            $t->date('due_on');
            $t->unsignedBigInteger('amount');
            $t->unique(['contract_id', 'sequence']);
            $t->unique(['book_id', 'contract_id', 'id'], 'installment_period_scope');
            $t->index(['book_id', 'due_on', 'contract_id']);
        });
        Schema::create('installment_payments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('book_id');
            $t->unsignedBigInteger('contract_id');
            $t->unsignedBigInteger('period_id');
            $t->foreign(['book_id', 'contract_id', 'period_id'], 'installment_payment_scope')->references(['book_id', 'contract_id', 'id'])->on('installment_periods');
            $t->foreignId('created_by')->constrained('users');
            $t->unsignedBigInteger('amount');
            $t->date('paid_on');
            $t->string('note', 240)->nullable();
            $t->uuid('request_id');
            $t->timestamp('voided_at')->nullable();
            $t->timestamps();
            $t->unique(['book_id', 'request_id']);
            $t->index(['book_id', 'period_id', 'voided_at']);
            $t->index(['book_id', 'paid_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_payments');
        Schema::dropIfExists('installment_periods');
        Schema::dropIfExists('installment_contracts');
    }
};
