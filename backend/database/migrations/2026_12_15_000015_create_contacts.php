<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->enum('visibility', ['private', 'household'])->default('private');
            $t->enum('category', ['repair', 'garage', 'shop', 'service', 'other']);
            $t->string('name', 100);
            $t->string('organization', 100)->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('email', 100)->nullable();
            $t->string('website', 250)->nullable();
            $t->string('address', 240)->nullable();
            $t->string('note', 500)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['household_id', 'visibility', 'name', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
