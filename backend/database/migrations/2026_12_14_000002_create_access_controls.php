<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('active_household_id')->nullable()->constrained('households');
            $t->foreignId('active_family_group_id')->nullable()->constrained('family_groups');
        });
        Schema::create('invitations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('family_group_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('created_by')->constrained('users');
            $t->string('email');
            $t->enum('role', ['viewer', 'member']);
            $t->char('token_hash', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamp('revoked_at')->nullable();
            $t->timestamp('used_at')->nullable();
            $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->constrained('users');
            $t->foreignId('household_id')->nullable()->constrained();
            $t->foreignId('family_group_id')->nullable()->constrained();
            $t->string('action', 50);
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->timestamp('created_at');
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users ADD CONSTRAINT one_active CHECK (active_household_id IS NULL OR active_family_group_id IS NULL)');
            foreach (['invitations', 'audit_logs'] as $table) {
                DB::statement("ALTER TABLE $table ADD CHECK ((household_id IS NULL) <> (family_group_id IS NULL))");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('invitations');
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users DROP CHECK one_active');
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('active_household_id');
            $t->dropConstrainedForeignId('active_family_group_id');
        });
    }
};
