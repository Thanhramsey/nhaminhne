<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pantry_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->string('name', 80);
            $t->unsignedInteger('quantity');
            $t->string('unit', 20);
            $t->date('expires_on')->nullable();
            $t->enum('location', ['fridge', 'freezer', 'shelf']);
            $t->string('note', 240)->nullable();
            $t->foreignId('event_id')->nullable()->unique()->constrained('events')->nullOnDelete();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['household_id', 'expires_on', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pantry_items');
    }
};
