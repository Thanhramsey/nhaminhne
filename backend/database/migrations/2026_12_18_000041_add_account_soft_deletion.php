<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('deleted_at')->nullable()->index();
            $table->foreignId('deleted_in_family_id')->nullable()->constrained('family_groups')->restrictOnDelete();
            $table->unsignedInteger('account_session_version')->default(0);
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNotNull('deleted_at')->exists() || DB::table('users')->where('account_session_version', '>', 0)->exists()) {
            throw new RuntimeException('Account lifecycle data must be retained.');
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deleted_in_family_id');
            $table->dropColumn(['deleted_at', 'account_session_version']);
        });
    }
};
