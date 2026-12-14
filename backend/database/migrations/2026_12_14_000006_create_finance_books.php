<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_books', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_user_id')->nullable()->unique()->constrained('users');
            $t->foreignId('household_id')->nullable()->unique()->constrained();
            $t->boolean('enabled')->default(false);
            $t->timestamps();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE finance_books ADD CONSTRAINT one_book_owner CHECK ((owner_user_id IS NULL) <> (household_id IS NULL))');
        }
        foreach (['wallets', 'expense_categories'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->foreignId('book_id')->constrained('finance_books');
                $t->string('name', 60);
                if ($table === 'wallets') {
                    $t->enum('kind', ['cash', 'account']);
                    $t->bigInteger('opening');
                } else {
                    $t->enum('kind', ['income', 'expense']);
                }
                $t->unique(['book_id', 'id']);
                $t->timestamps();
            });
        }
        Schema::create('budgets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('finance_books');
            $t->date('month');
            $t->unsignedBigInteger('amount');
            $t->timestamps();
            $t->unique(['book_id', 'month']);
        });
        foreach (['recurring_transactions', 'transactions'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->foreignId('book_id')->constrained('finance_books');
                $t->foreignId('created_by')->constrained('users');
                $t->foreignId('wallet_id');
                $t->foreignId('category_id')->nullable();
                $t->foreign(['book_id', 'wallet_id'])->references(['book_id', 'id'])->on('wallets');
                $t->foreign(['book_id', 'category_id'])->references(['book_id', 'id'])->on('expense_categories');
                $t->unsignedBigInteger('amount');
                $t->string('note', 240)->nullable();
                if ($table === 'recurring_transactions') {
                    $t->enum('kind', ['income', 'expense']);
                    $t->date('starts_on');
                    $t->date('next_on')->nullable();
                    $t->index(['book_id', 'next_on']);
                    $t->unique(['book_id', 'id']);
                } else {
                    $t->enum('kind', ['income', 'expense', 'transfer', 'received']);
                    $t->date('occurred_on');
                    $t->uuid('transfer_group_id')->nullable();
                    $t->unique(['transfer_group_id', 'kind']);
                    $t->uuid('request_id')->nullable();
                    $t->unique(['book_id', 'request_id']);
                    $t->unsignedInteger('version')->default(1);
                    $t->foreignId('rule_id')->nullable();
                    $t->foreign(['book_id', 'rule_id'])->references(['book_id', 'id'])->on('recurring_transactions');
                    $t->index(['book_id', 'occurred_on', 'id']);
                }
                $t->timestamps();
            });
        }
        Schema::create('finance_audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('finance_books');
            $t->foreignId('actor_id')->constrained('users');
            $t->string('action', 40);
            $t->unsignedBigInteger('record_id')->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['finance_audits', 'transactions', 'recurring_transactions', 'budgets', 'expense_categories', 'wallets', 'finance_books'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
