<?php

namespace App\Operations;

use Illuminate\Support\Facades\DB;

final class Readiness
{
    public static function checks(): array
    {
        $production = app()->environment('production');
        try {
            DB::select('SELECT 1');
            $connected = true;
        } catch (\Throwable) {
            $connected = false;
        }

        return [
            'php_83' => PHP_VERSION_ID >= 80300,
            'mysql' => config('database.default') === 'mysql',
            'database_connected' => $connected,
            'limited_database_user' => config('database.connections.mysql.username') !== 'root',
            'outbound_disabled' => ! config('reminders.automation') && ! config('reminders.push'),
            'app_key_configured' => (bool) config('app.key'),
            'debug_off' => ! config('app.debug'),
            'secure_cookie' => (bool) config('session.secure'),
            'session_encrypted' => (bool) config('session.encrypt'),
            'https_url' => str_starts_with((string) config('app.url'), 'https://'),
            'private_file_urls_disabled' => ! config('filesystems.disks.local.serve'),
            'zip_aes256' => class_exists(\ZipArchive::class) && \ZipArchive::isEncryptionMethodSupported(\ZipArchive::EM_AES_256, true),
            'production_mode' => $production,
        ];
    }
}
