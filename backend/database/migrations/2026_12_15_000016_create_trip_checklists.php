<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_checklists', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->string('name', 100);
            $t->date('starts_on');
            $t->string('destination', 160)->nullable();
            $t->string('note', 500)->nullable();
            $t->json('items');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['household_id', 'starts_on', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_checklists');
    }
};
