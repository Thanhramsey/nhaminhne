<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->char('fingerprint', 64)->unique();
            $t->text('encrypted_subscription');
            $t->timestamps();
        });
        Schema::create('inbox_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('occurrence');
            $t->date('due_on');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->unique(['event_id', 'user_id', 'occurrence', 'due_on'], 'inbox_occurrence');
            $t->index(['user_id', 'due_on']);
            $t->index('due_on');
        });
        Schema::create('notification_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('inbox_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('push_subscription_id')->constrained()->cascadeOnDelete();
            $t->enum('status', ['pending', 'sent', 'failed'])->default('pending');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->unsignedSmallInteger('http_status')->nullable();
            $t->dateTime('available_at');
            $t->timestamps();
            $t->unique(['inbox_item_id', 'push_subscription_id'], 'one_push_per_device');
            $t->index(['status', 'available_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('inbox_items');
        Schema::dropIfExists('push_subscriptions');
    }
};
