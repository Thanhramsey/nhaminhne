<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_record_notices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('child_record_id')->constrained()->cascadeOnDelete();
            $t->foreignId('family_group_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->unique(['child_record_id', 'user_id']);
            $t->index(['user_id', 'created_at']);
        });
        Schema::create('child_notice_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('child_record_notice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('push_subscription_id')->constrained()->cascadeOnDelete();
            $t->string('status', 10)->default('pending');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->unsignedSmallInteger('http_status')->nullable();
            $t->dateTime('available_at');
            $t->timestamps();
            $t->unique(['child_record_notice_id', 'push_subscription_id'], 'one_child_push_device');
            $t->index(['status', 'available_at']);
        });
    }
    public function down(): void
    {
        if (DB::table('child_record_notices')->exists()) throw new RuntimeException('Child notice history must be retained.');
        Schema::dropIfExists('child_notice_deliveries');
        Schema::dropIfExists('child_record_notices');
    }
};
