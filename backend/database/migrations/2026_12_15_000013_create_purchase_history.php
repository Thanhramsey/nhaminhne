<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->uuid('request_id');
            $t->char('image_hash', 64)->nullable();
            $t->timestamps();
            $t->unique(['household_id', 'request_id']);
            $t->unique(['household_id', 'image_hash']);
            $t->unique(['household_id', 'id']);
        });
        Schema::create('purchase_prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('household_id')->constrained();
            $t->foreignId('purchase_batch_id');
            $t->foreign(['household_id', 'purchase_batch_id'])->references(['household_id', 'id'])->on('purchase_batches');
            $t->foreignId('pantry_item_id')->nullable()->constrained('pantry_items')->nullOnDelete();
            $t->string('name', 80);
            $t->string('unit', 20);
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('total');
            $t->date('purchased_on');
            $t->string('shop', 100)->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamp('voided_at')->nullable();
            $t->timestamps();
            $t->index(['household_id', 'name', 'unit', 'purchased_on', 'id'], 'price_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_prices');
        Schema::dropIfExists('purchase_batches');
    }
};
