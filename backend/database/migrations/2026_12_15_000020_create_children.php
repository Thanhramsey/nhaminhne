<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_user_id')->constrained('users');
            $t->string('name', 100);
            $t->date('birth_on');
            $t->string('note', 240)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['owner_user_id', 'id']);
        });
        Schema::create('child_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('child_id')->constrained('child_profiles')->cascadeOnDelete();
            $t->enum('kind', ['milestone', 'growth', 'school', 'vaccine']);
            $t->enum('status', ['planned', 'done']);
            $t->date('recorded_on');
            $t->string('title', 100);
            $t->decimal('height_cm', 5, 1)->nullable();
            $t->decimal('weight_kg', 6, 3)->nullable();
            $t->string('note', 500)->nullable();
            $t->timestamps();
            $t->index(['child_id', 'recorded_on', 'id']);
        });
        Schema::create('child_audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_user_id')->constrained('users');
            $t->string('action', 40);
            $t->unsignedBigInteger('record_id');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_audits');
        Schema::dropIfExists('child_records');
        Schema::dropIfExists('child_profiles');
    }
};
