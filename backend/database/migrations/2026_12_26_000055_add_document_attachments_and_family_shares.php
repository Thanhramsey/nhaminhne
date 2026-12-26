<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_deadlines', function (Blueprint $table) {
            $table->date('expires_on')->nullable()->change();
            $table->unique(['id', 'household_id'], 'document_deadlines_id_household_unique');
        });

        Schema::create('document_deadline_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_deadline_id')->constrained()->cascadeOnDelete();
            $table->string('path')->unique();
            $table->string('mime', 40);
            $table->unsignedBigInteger('size');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['document_deadline_id', 'id']);
        });

        Schema::create('document_deadline_family_shares', function (Blueprint $table) {
            $table->unsignedBigInteger('document_deadline_id')->primary();
            $table->unsignedBigInteger('household_id');
            $table->unsignedBigInteger('family_group_id');
            $table->foreign(['document_deadline_id', 'household_id'], 'document_deadline_share_document_fk')
                ->references(['id', 'household_id'])->on('document_deadlines')->cascadeOnDelete();
            $table->foreign(['family_group_id', 'household_id'], 'document_deadline_share_link_fk')
                ->references(['family_group_id', 'household_id'])->on('family_account_households')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('document_deadline_files')->exists()
            || DB::table('document_deadline_family_shares')->exists()
            || DB::table('document_deadlines')->whereNull('expires_on')->exists()) {
            throw new RuntimeException('Document attachments, shares, and non-expiring records must be retained.');
        }

        Schema::dropIfExists('document_deadline_family_shares');
        Schema::dropIfExists('document_deadline_files');
        Schema::table('document_deadlines', function (Blueprint $table) {
            $table->dropUnique('document_deadlines_id_household_unique');
            $table->date('expires_on')->nullable(false)->change();
        });
    }
};
