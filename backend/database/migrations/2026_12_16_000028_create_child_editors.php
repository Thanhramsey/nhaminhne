<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('child_household_shares', fn (Blueprint $t) => $t->unique(['child_id', 'household_id'], 'child_shared_household_pair'));
        Schema::create('child_editors', function (Blueprint $t) {
            $t->unsignedBigInteger('child_id');
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('household_id');
            $t->timestamps();
            $t->primary(['child_id', 'user_id']);
            $t->foreign(['child_id', 'household_id'])->references(['child_id', 'household_id'])->on('child_household_shares')->cascadeOnDelete();
            $t->foreign(['user_id', 'household_id'])->references(['user_id', 'household_id'])->on('household_members')->cascadeOnDelete();
        });
        Schema::table('child_audits', fn (Blueprint $t) => $t->foreignId('actor_user_id')->nullable()->constrained('users'));
    }

    public function down(): void
    {
        Schema::dropIfExists('child_editors');
        Schema::table('child_audits', function (Blueprint $t) {
            $t->dropForeign(['actor_user_id']);
            $t->dropColumn('actor_user_id');
        });
        Schema::table('child_household_shares', fn (Blueprint $t) => $t->dropUnique('child_shared_household_pair'));
    }
};
