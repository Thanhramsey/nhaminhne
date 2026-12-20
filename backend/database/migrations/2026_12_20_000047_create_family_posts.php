<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('family_group_id')->constrained()->cascadeOnDelete();
            $t->foreignId('author_user_id')->constrained('users')->restrictOnDelete();
            $t->text('body');
            $t->uuid('request_id');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['family_group_id', 'author_user_id', 'request_id'], 'family_post_request');
            $t->index(['family_group_id', 'deleted_at', 'id'], 'family_posts_feed');
            $t->index(['family_group_id', 'author_user_id', 'id'], 'family_posts_author');
        });
        Schema::create('family_post_replies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained('family_posts')->cascadeOnDelete();
            $t->foreignId('author_user_id')->constrained('users')->restrictOnDelete();
            $t->text('body');
            $t->uuid('request_id');
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['post_id', 'author_user_id', 'request_id'], 'family_reply_request');
            $t->index(['post_id', 'deleted_at', 'id'], 'family_replies_page');
        });
    }

    public function down(): void
    {
        if (DB::table('family_posts')->exists() || DB::table('family_post_replies')->exists()) {
            throw new RuntimeException('Keep family posts and replies.');
        }
        Schema::dropIfExists('family_post_replies');
        Schema::dropIfExists('family_posts');
    }
};
