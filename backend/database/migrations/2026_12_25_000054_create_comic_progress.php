<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comic_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('series', 80);
            $table->string('volume', 80);
            $table->unsignedInteger('page');
            $table->timestamp('updated_at');
            $table->unique(['user_id', 'series', 'volume']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comic_progress');
    }
};
