<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->char('reminder_time', 5)->default('08:00');
            $table->unsignedTinyInteger('reminder_repeat_days')->default(0);
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('events')->where('reminder_time', '!=', '08:00')->orWhere('reminder_repeat_days', '!=', 0)->exists()) {
            throw new RuntimeException('Không thể bỏ cấu hình nhắc đang được sử dụng.');
        }
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn(['reminder_time', 'reminder_repeat_days']));
    }
};
