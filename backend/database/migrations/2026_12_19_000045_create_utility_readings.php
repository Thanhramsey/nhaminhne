<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utility_readings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('finance_books');
            $t->foreignId('created_by')->constrained('users');
            $t->string('kind', 8);
            $t->date('period');
            $t->unsignedInteger('opening')->nullable();
            $t->unsignedInteger('closing')->nullable();
            $t->unsignedBigInteger('amount')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['book_id', 'kind', 'period']);
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('utility_readings')->exists()) {
            throw new RuntimeException('Utility readings must be preserved.');
        }
        Schema::dropIfExists('utility_readings');
    }
};
