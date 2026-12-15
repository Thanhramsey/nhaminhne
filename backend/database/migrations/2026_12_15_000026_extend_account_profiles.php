<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->date('birth_on')->nullable();
            $t->string('gender', 16)->nullable();
            $t->string('nickname', 60)->nullable();
            $t->text('national_id')->nullable();
            $t->string('avatar_path')->nullable();
        });
        Schema::create('profile_family_shares', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('family_group_id')->constrained()->cascadeOnDelete();
            foreach (['birth', 'gender', 'nickname', 'avatar'] as $field) {
                $t->boolean('show_'.$field)->default(false);
            }
            $t->timestamps();
            $t->primary(['user_id', 'family_group_id']);
        });
        Schema::table('tool_records', function (Blueprint $t) {
            $t->foreignId('linked_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unique(['family_group_id', 'linked_user_id'], 'family_person_account');
        });
    }

    public function down(): void
    {
        Schema::table('tool_records', function (Blueprint $t) {
            $t->dropUnique('family_person_account');
            $t->dropConstrainedForeignId('linked_user_id');
        });
        Schema::dropIfExists('profile_family_shares');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['birth_on', 'gender', 'nickname', 'national_id', 'avatar_path']));
    }
};
