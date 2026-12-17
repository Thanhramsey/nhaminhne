<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('child_profiles', 'linked_user_id')) {
            Schema::table('child_profiles', function (Blueprint $t) {
                $t->unsignedBigInteger('linked_user_id')->nullable();
            });
        }
        if (! Schema::hasIndex('child_profiles', 'child_linked_user_unique')) {
            Schema::table('child_profiles', fn (Blueprint $t) => $t->unique('linked_user_id', 'child_linked_user_unique'));
        }
        $profileForeigns = array_column(Schema::getForeignKeys('child_profiles'), 'name');
        if (! in_array('child_linked_user', $profileForeigns, true)) {
            Schema::table('child_profiles', fn (Blueprint $t) => $t->foreign('linked_user_id', 'child_linked_user')->references('id')->on('users')->nullOnDelete());
        }

        if (! Schema::hasTable('child_family_group_shares')) {
            Schema::create('child_family_group_shares', function (Blueprint $t) {
                $t->unsignedBigInteger('child_id')->primary();
                $t->unsignedBigInteger('owner_user_id');
                $t->unsignedBigInteger('family_group_id');
                $t->timestamps();
                $t->foreign(['child_id', 'owner_user_id'], 'child_family_profile')->references(['id', 'owner_user_id'])->on('child_profiles')->cascadeOnDelete();
                $t->foreign(['owner_user_id', 'family_group_id'], 'child_family_member')->references(['user_id', 'family_group_id'])->on('family_group_members')->cascadeOnDelete();
                $t->index(['family_group_id', 'child_id'], 'child_family_lookup');
            });
        }
        $shareForeigns = array_column(Schema::getForeignKeys('child_family_group_shares'), 'name');
        if (! in_array('child_family_profile', $shareForeigns, true)) {
            Schema::table('child_family_group_shares', fn (Blueprint $t) => $t->foreign(['child_id', 'owner_user_id'], 'child_family_profile')->references(['id', 'owner_user_id'])->on('child_profiles')->cascadeOnDelete());
        }
        if (! in_array('child_family_member', $shareForeigns, true)) {
            Schema::table('child_family_group_shares', fn (Blueprint $t) => $t->foreign(['owner_user_id', 'family_group_id'], 'child_family_member')->references(['user_id', 'family_group_id'])->on('family_group_members')->cascadeOnDelete());
        }
        if (! Schema::hasIndex('child_family_group_shares', 'child_family_lookup')) {
            Schema::table('child_family_group_shares', fn (Blueprint $t) => $t->index(['family_group_id', 'child_id'], 'child_family_lookup'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('child_family_group_shares');
        Schema::table('child_profiles', function (Blueprint $t) {
            $t->dropForeign('child_linked_user');
            $t->dropUnique('child_linked_user_unique');
            $t->dropColumn('linked_user_id');
        });
    }
};
