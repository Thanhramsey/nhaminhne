<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tool_reminders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tool_record_id')->constrained()->cascadeOnDelete();
            $t->foreignId('event_id')->unique()->constrained('events')->cascadeOnDelete();
            $t->string('label', 30);
            $t->timestamps();
        });
        Schema::table('tool_logs', function (Blueprint $t) {
            $t->date('cycle_due')->nullable();
            $t->date('next_due')->nullable();
            $t->unsignedInteger('version')->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tool_reminders');
        Schema::table('tool_logs', fn (Blueprint $t) => $t->dropColumn(['cycle_due', 'next_due', 'version']));
    }
};
