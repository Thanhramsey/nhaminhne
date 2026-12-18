<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $multipleOwners = DB::table('finance_books')->select('owner_user_id')->whereNotNull('owner_user_id')->groupBy('owner_user_id')->havingRaw('COUNT(*) > 1')->exists();
        $multipleHouseholds = DB::table('finance_books')->select('household_id')->whereNotNull('household_id')->groupBy('household_id')->havingRaw('COUNT(*) > 1')->exists();
        if ($multipleOwners || $multipleHouseholds) {
            throw new RuntimeException('Cannot restore the one-book-per-scope rule while duplicate books exist. No rows were changed.');
        }

        Schema::table('finance_books', function (Blueprint $t) {
            $t->unique('owner_user_id');
            $t->unique('household_id');
        });
    }

    public function down(): void
    {
        Schema::table('finance_books', function (Blueprint $t) {
            $t->dropUnique(['owner_user_id']);
            $t->dropUnique(['household_id']);
        });
    }
};
