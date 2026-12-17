<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('child_record_photos', function (Blueprint $t) {
            $t->string('mime', 60)->default('image/jpeg');
            $t->uuid('request_id')->nullable();
            $t->unique(['child_record_id', 'request_id'], 'child_media_request_unique');
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('child_record_photos')->where('mime', '!=', 'image/jpeg')->exists()) {
            throw new RuntimeException('Cannot roll back while diary videos exist.');
        }
        Schema::table('child_record_photos', function (Blueprint $t) {
            $t->dropUnique('child_media_request_unique');
            $t->dropColumn(['mime', 'request_id']);
        });
    }
};
