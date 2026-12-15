<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_goals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('finance_books');
            $t->foreignId('created_by')->constrained('users');
            $t->string('name', 100);
            $t->unsignedBigInteger('target');
            $t->date('target_on')->nullable();
            $t->string('note', 240)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['book_id', 'id']);
            $t->index(['book_id', 'target_on', 'id']);
        });
        Schema::create('savings_entries', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('book_id');
            $t->unsignedBigInteger('goal_id');
            $t->foreign(['book_id', 'goal_id'])->references(['book_id', 'id'])->on('savings_goals');
            $t->foreignId('created_by')->constrained('users');
            $t->enum('kind', ['deposit', 'withdraw']);
            $t->unsignedBigInteger('amount');
            $t->date('occurred_on');
            $t->string('note', 240)->nullable();
            $t->uuid('request_id');
            $t->timestamps();
            $t->unique(['book_id', 'request_id']);
            $t->index(['book_id', 'goal_id', 'occurred_on', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_entries');
        Schema::dropIfExists('savings_goals');
    }
};
