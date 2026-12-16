<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_account_admins', function (Blueprint $t) {
            $t->unsignedBigInteger('family_group_id');
            $t->unsignedBigInteger('user_id');
            $t->timestamps();
            $t->primary(['family_group_id', 'user_id']);
            $t->foreign(['user_id', 'family_group_id'])->references(['user_id', 'family_group_id'])->on('family_group_members')->cascadeOnDelete();
        });
        Schema::create('family_account_households', function (Blueprint $t) {
            $t->foreignId('family_group_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('household_id');
            $t->unsignedBigInteger('approved_by');
            $t->timestamps();
            $t->primary(['family_group_id', 'household_id']);
            $t->foreign(['approved_by', 'household_id'])->references(['user_id', 'household_id'])->on('household_members')->cascadeOnDelete();
        });
        Schema::table('users', fn (Blueprint $t) => $t->boolean('must_change_password')->default(false));
    }

    public function down(): void
    {
        Schema::dropIfExists('family_account_households');
        Schema::dropIfExists('family_account_admins');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('must_change_password'));
    }
};
