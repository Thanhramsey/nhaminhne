<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_books', function (Blueprint $t) {
            $t->dropForeign(['owner_user_id']);
            $t->dropForeign(['household_id']);
            $t->dropUnique(['owner_user_id']);
            $t->dropUnique(['household_id']);
            $t->string('name', 80)->default('Sổ chính');
            $t->unsignedInteger('version')->default(1);
            $t->softDeletes();
            $t->index(['owner_user_id', 'deleted_at']);
            $t->index(['household_id', 'deleted_at']);
            $t->foreign('owner_user_id')->references('id')->on('users');
            $t->foreign('household_id')->references('id')->on('households');
        });
        Schema::table('expense_categories', function (Blueprint $t) {
            $t->unsignedInteger('version')->default(1);
            $t->softDeletes();
            $t->index(['book_id', 'deleted_at']);
        });
    }

    public function down(): void
    {
        $multipleOwners = DB::table('finance_books')->select('owner_user_id')->whereNotNull('owner_user_id')->groupBy('owner_user_id')->havingRaw('COUNT(*) > 1')->exists();
        $multipleHouseholds = DB::table('finance_books')->select('household_id')->whereNotNull('household_id')->groupBy('household_id')->havingRaw('COUNT(*) > 1')->exists();
        if ($multipleOwners || $multipleHouseholds) {
            throw new RuntimeException('Cannot roll back multiple finance books without removing user data.');
        }

        Schema::table('expense_categories', function (Blueprint $t) {
            $t->dropIndex(['book_id', 'deleted_at']);
            $t->dropSoftDeletes();
            $t->dropColumn('version');
        });
        Schema::table('finance_books', function (Blueprint $t) {
            $t->dropIndex(['owner_user_id', 'deleted_at']);
            $t->dropIndex(['household_id', 'deleted_at']);
            $t->dropSoftDeletes();
            $t->dropColumn(['name', 'version']);
            $t->unique('owner_user_id');
            $t->unique('household_id');
        });
    }
};
