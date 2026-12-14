<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            foreach (['owner_user_id' => 'users', 'household_id' => 'households', 'family_group_id' => 'family_groups'] as $key => $table) {
                $t->foreignId($key)->nullable()->constrained($table);
                $t->index([$key, 'starts_on']);
            }
            $t->foreignId('created_by')->constrained('users');
            $t->string('title', 120);
            $t->date('starts_on');
            $t->enum('recurrence', ['once', 'daily', 'weekly', 'monthly', 'yearly', 'lunar']);
            $t->enum('leap_policy', ['regular', 'leap', 'both']);
            $t->enum('missing_policy', ['skip', 'last']);
            $t->unsignedTinyInteger('lead_days')->nullable();
            $t->timestamps();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE events ADD CONSTRAINT event_scope CHECK ((owner_user_id IS NOT NULL)+(household_id IS NOT NULL)+(family_group_id IS NOT NULL)=1)');
        }
        Schema::create('reminder_states', function (Blueprint $t) {
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('occurrence');
            $t->boolean('done')->default(false);
            $t->date('snooze_until')->nullable();
            $t->timestamps();
            $t->primary(['event_id', 'user_id', 'occurrence']);
            $t->index(['user_id', 'snooze_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_states');
        Schema::dropIfExists('events');
    }
};
