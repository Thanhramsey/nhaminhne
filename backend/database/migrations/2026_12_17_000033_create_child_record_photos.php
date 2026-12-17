<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_record_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('child_record_id')->constrained('child_records')->cascadeOnDelete();
            $t->string('path');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_record_photos');
    }
};
