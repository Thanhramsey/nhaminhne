<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_transaction_photos', function (Blueprint $t) {
            $t->string('mime', 40)->default('image/jpeg');
            $t->uuid('upload_uuid')->nullable();
            $t->unique(['book_id', 'upload_uuid'], 'finance_media_upload_unique');
        });
    }

    public function down(): void
    {
        if (DB::table('finance_transaction_photos')->where('mime', '!=', 'image/jpeg')->exists()) throw new RuntimeException('Không rollback khi còn video giao dịch.');
        Schema::table('finance_transaction_photos', function (Blueprint $t) {
            $t->dropUnique('finance_media_upload_unique');
            $t->dropColumn(['mime', 'upload_uuid']);
        });
    }
};
