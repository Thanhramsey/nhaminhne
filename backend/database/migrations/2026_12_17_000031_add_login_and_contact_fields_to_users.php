<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('username', 40)->nullable()->unique();
            $t->string('email')->nullable()->change();
            foreach (['phone_1' => 16, 'phone_2' => 16, 'facebook' => 255, 'zalo' => 255, 'tiktok' => 255, 'instagram' => 255, 'hometown' => 100, 'address' => 250, 'occupation' => 100, 'bio' => 500] as $field => $length) {
                $t->string($field, $length)->nullable();
            }
        });
        // Only the new identifier is filled; no password, email, membership or profile is changed.
        DB::table('users')->select(['id', 'email'])->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                $base = strtolower(explode('@', (string) $row->email)[0]);
                $base = trim(preg_replace('/[^a-z0-9._-]/', '', $base), '._-');
                if (strlen($base) < 3) {
                    $base = 'user_'.$row->id;
                }
                $base = substr($base, 0, 40);
                $candidate = $base;
                $suffix = 0;
                while (DB::table('users')->where('username', $candidate)->exists()) {
                    $tail = '_'.$row->id.($suffix ? '_'.$suffix : '');
                    $candidate = substr($base, 0, 40 - strlen($tail)).$tail;
                    $suffix++;
                }
                DB::table('users')->where('id', $row->id)->whereNull('username')->update(['username' => $candidate]);
            }
        });
        Schema::table('users', fn (Blueprint $t) => $t->string('username', 40)->nullable(false)->change());
    }

    public function down(): void
    {
        if (DB::table('users')->exists()) {
            throw new RuntimeException('Rollback requires a reviewed data migration; login/contact data must not be discarded.');
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique('users_username_unique');
            $t->dropColumn(['username', 'phone_1', 'phone_2', 'facebook', 'zalo', 'tiktok', 'instagram', 'hometown', 'address', 'occupation', 'bio']);
            $t->string('email')->nullable(false)->change();
        });
    }
};
