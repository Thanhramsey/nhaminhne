<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('payment_qr_path')->nullable();
            $table->unsignedInteger('payment_qr_version')->default(0);
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('users')->whereNotNull('payment_qr_path')->exists()) {
            throw new RuntimeException('Remove account payment QR images before rolling back.');
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['payment_qr_path', 'payment_qr_version']));
    }
};
