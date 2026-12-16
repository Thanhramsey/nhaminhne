<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL DDL commits individually. Resume an interrupted additive migration
        // without dropping a table or touching existing child data.
        if (! Schema::hasIndex('child_profiles', 'child_owner_pair')) {
            Schema::table('child_profiles', fn (Blueprint $t) => $t->unique(['id', 'owner_user_id'], 'child_owner_pair'));
        }
        if (! Schema::hasTable('child_household_shares')) {
            Schema::create('child_household_shares', function (Blueprint $t) {
                $t->unsignedBigInteger('child_id')->primary();
                $t->unsignedBigInteger('owner_user_id');
                $t->unsignedBigInteger('household_id');
                $t->timestamps();
                $t->foreign(['child_id', 'owner_user_id'], 'child_share_profile')->references(['id', 'owner_user_id'])->on('child_profiles')->cascadeOnDelete();
                $t->foreign(['owner_user_id', 'household_id'], 'child_share_member')->references(['user_id', 'household_id'])->on('household_members')->cascadeOnDelete();
                $t->index(['household_id', 'child_id'], 'child_share_household');
            });
        }
        $foreigns = array_column(Schema::getForeignKeys('child_household_shares'), 'name');
        if (! in_array('child_share_profile', $foreigns, true)) {
            Schema::table('child_household_shares', fn (Blueprint $t) => $t->foreign(['child_id', 'owner_user_id'], 'child_share_profile')->references(['id', 'owner_user_id'])->on('child_profiles')->cascadeOnDelete());
        }
        if (! in_array('child_share_member', $foreigns, true)) {
            Schema::table('child_household_shares', fn (Blueprint $t) => $t->foreign(['owner_user_id', 'household_id'], 'child_share_member')->references(['user_id', 'household_id'])->on('household_members')->cascadeOnDelete());
        }
        if (! Schema::hasIndex('child_household_shares', 'child_share_household')) {
            Schema::table('child_household_shares', fn (Blueprint $t) => $t->index(['household_id', 'child_id'], 'child_share_household'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('child_household_shares');
        Schema::table('child_profiles', fn (Blueprint $t) => $t->dropUnique('child_owner_pair'));
    }
};
