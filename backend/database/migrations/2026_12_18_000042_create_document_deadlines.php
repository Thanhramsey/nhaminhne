<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_deadlines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $t->foreignId('household_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->string('name', 100);
            $t->string('category', 20);
            $t->date('expires_on');
            $t->string('reminder_time', 5)->default('08:00');
            $t->json('lead_days');
            $t->string('note', 500)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['owner_user_id', 'expires_on', 'id']);
            $t->index(['household_id', 'expires_on', 'id']);
        });
        if (DB::getDriverName() === 'mysql') DB::statement('ALTER TABLE document_deadlines ADD CONSTRAINT document_deadline_scope CHECK ((owner_user_id IS NULL) <> (household_id IS NULL))');
        Schema::create('document_deadline_events', function (Blueprint $t) {
            $t->foreignId('document_deadline_id')->constrained()->cascadeOnDelete();
            $t->foreignId('event_id')->unique()->constrained()->cascadeOnDelete();
            $t->primary(['document_deadline_id', 'event_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('document_deadlines')->exists()) throw new RuntimeException('Document reminders must be retained.');
        Schema::dropIfExists('document_deadline_events');
        Schema::dropIfExists('document_deadlines');
    }
};
