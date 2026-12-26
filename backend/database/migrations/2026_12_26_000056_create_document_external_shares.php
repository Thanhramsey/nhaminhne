<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_external_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_deadline_file_id')->constrained('document_deadline_files')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('household_id')->nullable();
            $table->foreign(['created_by', 'household_id'], 'document_external_share_member_fk')
                ->references(['user_id', 'household_id'])->on('household_members')->cascadeOnDelete();
            $table->unsignedInteger('account_session_version');
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['document_deadline_file_id', 'expires_at'], 'document_external_share_file_expiry_idx');
        });
    }

    public function down(): void
    {
        if (DB::table('document_external_shares')->exists()) {
            throw new RuntimeException('Document external share records must be retained.');
        }
        Schema::dropIfExists('document_external_shares');
    }
};
