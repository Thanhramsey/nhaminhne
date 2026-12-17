<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ORIGINAL = ['milestone', 'growth', 'school', 'vaccine'];

    public function up(): void
    {
        Schema::table('child_records', fn (Blueprint $t) => $t->enum('kind', [...self::ORIGINAL, 'memory', 'outing', 'birthday', 'daily', 'other'])->change());
    }

    public function down(): void
    {
        if (DB::table('child_records')->whereNotIn('kind', self::ORIGINAL)->exists()) {
            throw new RuntimeException('Cannot roll back while diary records use the new categories.');
        }
        Schema::table('child_records', fn (Blueprint $t) => $t->enum('kind', self::ORIGINAL)->change());
    }
};
