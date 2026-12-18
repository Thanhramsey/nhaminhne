<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lunar_reminder_settings', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->boolean('enabled')->default(true);
            $t->unsignedTinyInteger('days_before')->default(3);
            $t->string('reminder_time', 5)->default('08:00');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('lunar_reminder_events', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('occurrence');
            $t->foreignId('event_id')->unique()->constrained()->cascadeOnDelete();
            $t->primary(['user_id', 'occurrence']);
        });
    }
    public function down(): void
    {
        if (DB::table('lunar_reminder_settings')->exists()) throw new RuntimeException('Lunar reminder preferences must be retained.');
        Schema::dropIfExists('lunar_reminder_events');
        Schema::dropIfExists('lunar_reminder_settings');
    }
};
