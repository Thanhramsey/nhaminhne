<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $t) {
            $t->unsignedInteger('version')->default(1);
            $t->softDeletes();
            $t->index(['book_id', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $t) {
            $t->dropIndex(['book_id', 'deleted_at']);
            $t->dropSoftDeletes();
            $t->dropColumn('version');
        });
    }
};
