<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('family_post_media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained('family_posts')->cascadeOnDelete();
            $t->string('path')->unique();
            $t->string('mime', 40);
            $t->uuid('upload_uuid')->nullable();
            $t->timestamp('created_at');
            $t->unique(['post_id', 'upload_uuid']);
            $t->index(['post_id', 'id']);
        });
    }
    public function down(): void
    {
        if (DB::table('family_post_media')->exists()) throw new RuntimeException('Không rollback khi còn tệp bài đăng.');
        Schema::dropIfExists('family_post_media');
    }
};
