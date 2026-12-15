<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operation_runs', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->string('artifact_sha256', 64)->nullable();
            $t->unsignedBigInteger('duration_ms');
            $t->timestamp('completed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operation_runs');
    }
};
