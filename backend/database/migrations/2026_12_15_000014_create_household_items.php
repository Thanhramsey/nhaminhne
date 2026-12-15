<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('household_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->string('name', 100);
            $t->string('room', 60);
            $t->string('cabinet', 60)->nullable();
            $t->string('compartment', 60)->nullable();
            $t->string('note', 240)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['household_id', 'room', 'id']);
        });
        Schema::create('item_loans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('created_by')->constrained('users');
            $t->string('borrower', 100);
            $t->date('lent_on');
            $t->date('due_on')->nullable();
            $t->date('returned_on')->nullable();
            $t->string('note', 240)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_loans');
        Schema::dropIfExists('household_items');
    }
};
