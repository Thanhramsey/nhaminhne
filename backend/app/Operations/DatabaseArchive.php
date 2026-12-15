<?php

namespace App\Operations;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;

final class DatabaseArchive
{
    private static function mysql(): array
    {
        if (config('database.default') !== 'mysql') {
            throw new RuntimeException('Chỉ hỗ trợ MySQL.');
        }
        $c = config('database.connections.mysql');
        if (! preg_match('/\\A[A-Za-z0-9_]+\\z/', $c['database'])) {
            throw new RuntimeException('Tên schema không hợp lệ.');
        }

        return $c;
    }

    private static function credentials(string $dir, array $c): string
    {
        $path = $dir.'/client.cnf';
        $h = fopen($path, 'xb');
        if (! $h) {
            throw new RuntimeException('Không tạo được config riêng.');
        }chmod($path, 0600);
        $quote = fn ($s) => '"'.str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '\\n', '\\r'], (string) $s).'"';
        fwrite($h, "[client]\nuser=".$quote($c['username'])."\npassword=".$quote($c['password'] ?? '')."\nhost=".$quote($c['host'])."\nport=".(int) $c['port']."\n");
        fclose($h);

        return $path;
    }

    public static function backup(string $directory, #[\SensitiveParameter] string $password, bool $demo = false): string
    {
        $start = microtime(true);
        $c = self::mysql();
        if (! app()->isDownForMaintenance() && ! (app()->isLocal() && $demo && str_starts_with($c['database'], 'nhaminh_m8_'))) {
            throw new RuntimeException('Cần maintenance để snapshot DB và file nhất quán.');
        }
        if (DB::select('SHOW TRIGGERS')) {
            throw new RuntimeException('Schema có trigger chưa hỗ trợ.');
        }
        foreach (['ROUTINES' => 'ROUTINE_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA'] as $table => $column) {
            if (DB::table('information_schema.'.$table)->where($column, $c['database'])->exists()) {
                throw new RuntimeException('Schema có routine/event chưa hỗ trợ.');
            }
        }
        $root = Archive::safeRoot($directory);
        $work = $root.'/work-'.bin2hex(random_bytes(8));
        mkdir($work, 0700);
        try {
            $cnf = self::credentials($work, $c);
            $sql = $work.'/database.sql';
            $tables = [];
            foreach (DB::select('SHOW TABLES') as $table) {
                $name = array_values((array) $table)[0];
                if (! preg_match('/\\A[A-Za-z0-9_]+\\z/', $name)) {
                    throw new RuntimeException('Tên bảng không hợp lệ.');
                }$tables[$name] = (int) DB::table($name)->count();
            }
            $process = new Process(['mysqldump', '--defaults-extra-file='.$cnf, '--single-transaction', '--skip-lock-tables', '--no-tablespaces', '--set-gtid-purged=OFF', '--skip-triggers', '--hex-blob', '--default-character-set=utf8mb4', '--result-file='.$sql, $c['database']]);
            $process->setTimeout(180);
            $process->disableOutput();
            if ($process->run() !== 0) {
                throw new RuntimeException('mysqldump thất bại (đã ẩn credentials/SQL).');
            }chmod($sql, 0600);
            $target = $root.'/nhaminh-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(6)).'.zip';
            Archive::pack($sql, config('filesystems.disks.local.root'), $target, ['schema' => $c['database'], 'created_at' => gmdate(DATE_ATOM), 'tables' => $tables, 'app_key_fingerprint' => hash('sha256', (string) config('app.key'))], $password);
            DB::table('operation_runs')->insert(['kind' => 'backup', 'artifact_sha256' => hash_file('sha256', $target), 'duration_ms' => (int) ((microtime(true) - $start) * 1000), 'completed_at' => now()]);

            return $target;
        } finally {
            foreach (['client.cnf', 'database.sql'] as $name) {
                if (is_file($work.'/'.$name)) {
                    unlink($work.'/'.$name);
                }
            }rmdir($work);
        }
    }

    public static function restore(string $archive, string $target, string $directory, #[\SensitiveParameter] string $password): array
    {
        if (! app()->isLocal() || ! preg_match('/\\Anhaminh_restore_[a-f0-9]{12}\\z/', $target)) {
            throw new RuntimeException('Restore tự động chỉ local vào schema nhaminh_restore_<12 hex> mới.');
        }
        $start = microtime(true);
        $c = self::mysql();
        if (! in_array($c['host'], ['127.0.0.1', 'localhost'], true)) {
            throw new RuntimeException('Restore sandbox chỉ MySQL loopback.');
        }
        $manifest = Archive::unpack($archive, $directory, $password);
        if (! isset($manifest['tables']) || ! is_array($manifest['tables'])) {
            throw new RuntimeException('Thiếu bảng kiểm tra.');
        }
        if (! hash_equals($manifest['app_key_fingerprint'] ?? '', hash('sha256', (string) config('app.key')))) {
            throw new RuntimeException('Cần APP_KEY đúng với backup trước khi restore.');
        }
        $admin = new \PDO('mysql:host='.$c['host'].';port='.$c['port'].';charset=utf8mb4', $c['username'], $c['password'], [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $exists = $admin->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME=?');
        $exists->execute([$target]);
        if ($exists->fetch()) {
            throw new RuntimeException('Schema đích đã tồn tại, từ chối ghi đè.');
        }
        $user = 'nmrestore_'.bin2hex(random_bytes(6));
        $secret = bin2hex(random_bytes(24));
        $identity = $admin->quote($user)."@'localhost'";
        $created = false;
        $cnf = null;
        try {
            $admin->exec('CREATE DATABASE `'.$target.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $admin->exec('CREATE USER '.$identity.' IDENTIFIED BY '.$admin->quote($secret));
            $created = true;
            $admin->exec('GRANT ALL PRIVILEGES ON `'.$target.'`.* TO '.$identity);
            $cnf = self::credentials($directory, ['host' => $c['host'], 'port' => $c['port'], 'username' => $user, 'password' => $secret]);
            $sql = fopen($directory.'/database.sql', 'rb');
            $process = new Process(['mysql', '--defaults-extra-file='.$cnf, '--binary-mode=1', '--local-infile=0', '--default-character-set=utf8mb4', $target]);
            $process->setTimeout(180);
            $process->disableOutput();
            $process->setInput($sql);
            try {
                if ($process->run() !== 0) {
                    throw new RuntimeException('Nhập SQL thất bại, schema thử được giữ lại.');
                }
            } finally {
                fclose($sql);
            }
            $restored = new \PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$target.';charset=utf8mb4', $user, $secret, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            foreach ($manifest['tables'] as $table => $count) {
                if (! preg_match('/\\A[A-Za-z0-9_]+\\z/', $table) || (int) $restored->query('SELECT COUNT(*) FROM `'.$table.'`')->fetchColumn() !== $count) {
                    throw new RuntimeException('Số dòng khôi phục không khớp.');
                }
            }
            unlink($directory.'/database.sql');
            DB::table('operation_runs')->insert(['kind' => 'restore', 'artifact_sha256' => hash_file('sha256', $archive), 'duration_ms' => (int) ((microtime(true) - $start) * 1000), 'completed_at' => now()]);

            return ['schema' => $target, 'tables' => count($manifest['tables']), 'verified' => true, 'app_key_matches' => hash_equals($manifest['app_key_fingerprint'] ?? '', hash('sha256', (string) config('app.key')))];
        } finally {
            if ($cnf && is_file($cnf)) {
                unlink($cnf);
            }if ($created) {
                $admin->exec('DROP USER '.$identity);
            }
        }
    }
}
