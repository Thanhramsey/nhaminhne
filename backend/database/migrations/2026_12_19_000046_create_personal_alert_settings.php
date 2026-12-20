<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_alert_settings', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->json('clubs')->nullable();
            $t->unsignedTinyInteger('football_minutes')->nullable();
            $t->unsignedTinyInteger('birthday_days')->nullable();
            $t->unsignedInteger('version');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('personal_alert_settings')->exists()) throw new RuntimeException('Keep personal reminder preferences.');
        Schema::dropIfExists('personal_alert_settings');
    }
};
