<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['household', 'family_group'] as $type) {
            Schema::create($type.'s', function (Blueprint $t) {
                $t->id();
                $t->string('name', 80);
                $t->timestamps();
            });
            Schema::create($type.'_members', function (Blueprint $t) use ($type) {
                $t->foreignId($type.'_id')->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->enum('role', ['owner', 'member', 'viewer']);
                $t->timestamps();
                $t->primary(['user_id', $type.'_id']);
            });
        }
    }

    public function down(): void
    {
        foreach (['household', 'family_group'] as $type) {
            Schema::dropIfExists($type.'_members');
            Schema::dropIfExists($type.'s');
        }
    }
};
