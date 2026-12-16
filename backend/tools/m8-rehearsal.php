<?php

use App\Finance\Book;
use App\Finance\Report;
use App\Models\User;
use App\Operations\Archive;
use App\Operations\DatabaseArchive;
use GuzzleHttp\Client;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

// Local, synthetic data only. Never changes the configured application schema.
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/rehearsal-fixtures.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->isLocal() || config('database.default') !== 'mysql') {
    exit(1);
}
$c = config('database.connections.mysql');
if (! in_array($c['host'], ['127.0.0.1', 'localhost'], true)) {
    exit(1);
}
$id = bin2hex(random_bytes(6));
$source = 'nhaminh_m8_'.$id;
$target = 'nhaminh_restore_'.$id;
$root = dirname(base_path()).'/.local/m8/'.$id;
if (file_exists($root) || ! mkdir($root.'/source-private', 0700, true)) {
    exit(1);
}
file_put_contents($root.'/source-private/demo.txt', 'PRIVATE SYNTHETIC FIXTURE '.$id);
$admin = new PDO('mysql:host='.$c['host'].';port='.$c['port'].';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$server = null;
try {
    $admin->exec('CREATE DATABASE `'.$source.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    config(['database.connections.mysql.database' => $source, 'filesystems.disks.local.root' => $root.'/source-private', 'app.key' => 'base64:'.base64_encode(random_bytes(32)), 'logging.default' => 'null']);
    DB::purge('mysql');
    if (Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]) !== 0) {
        throw new RuntimeException('migrate');
    }
    Artisan::call('db:seed', ['--force' => true, '--no-interaction' => true]);
    $seed = Artisan::output();
    preg_match('/a@example\\.test\\s+(\\S+)/', $seed, $match);
    $fakePassword = $match[1] ?? throw new RuntimeException('seed');
    preg_match('/b@example\\.test\\s+(\\S+)/', $seed, $matchB);
    $fakePasswordB = $matchB[1] ?? throw new RuntimeException('seed B');
    unset($seed,$match,$matchB);
    auth()->guard('web')->setUser(User::findOrFail(1));
    DB::transaction(function () {
        Book::resolve('personal', 1, true)->toggle(true);
    });
    // Create B's separate private book without changing A's authorization.
    $bookA = DB::table('finance_books')->where('owner_user_id', 1)->value('id');
    $bookB = DB::table('finance_books')->insertGetId(['owner_user_id' => 2, 'enabled' => true, 'created_at' => now(), 'updated_at' => now()]);
    $walletA = DB::table('wallets')->insertGetId(['book_id' => $bookA, 'name' => 'A DEMO', 'kind' => 'cash', 'opening' => 0, 'created_at' => now(), 'updated_at' => now()]);
    $walletB = DB::table('wallets')->insertGetId(['book_id' => $bookB, 'name' => 'B DEMO', 'kind' => 'cash', 'opening' => 0, 'created_at' => now(), 'updated_at' => now()]);
    $fixtures = RehearsalFixtures::seed($root.'/source-private', (int) $bookA);
    $income = 0;
    $expense = 0;
    $start = microtime(true);
    DB::transaction(function () use ($bookA, $bookB, $walletA, $walletB, &$income, &$expense) {
        for ($offset = 0; $offset < 100000; $offset += 500) {
            $batch = [];
            for ($i = $offset; $i < $offset + 500; $i++) {
                $a = $i < 90000;
                $kind = $i % 2 ? 'expense' : 'income';
                $amount = 1000 + $i % 9000;
                if ($a) {
                    if ($kind === 'income') {
                        $income += $amount;
                    } else {
                        $expense += $amount;
                    }
                }
                $batch[] = ['book_id' => $a ? $bookA : $bookB, 'created_by' => $a ? 1 : 2, 'wallet_id' => $a ? $walletA : $walletB, 'kind' => $kind, 'amount' => $amount, 'occurred_on' => gmdate('Y-m-d', strtotime('2018-01-01 UTC') + ($i % 3285) * 86400), 'created_at' => now(), 'updated_at' => now()];
            }DB::table('transactions')->insert($batch);
        }
    });
    $seedMs = (int) ((microtime(true) - $start) * 1000);
    $times = [];
    for ($i = 0; $i < 5; $i++) {
        $start = microtime(true);
        $data = DB::transaction(fn () => (new Report(Book::resolve('personal', 1), Request::create('/', 'GET', ['from' => '2018-01-01', 'to' => '2026-12-31', 'page' => 1])))->data());
        $times[] = round((microtime(true) - $start) * 1000, 2);
        if ($data['count'] !== 90000 || $data['income'] !== (string) $income || $data['expense'] !== (string) $expense || count($data['items']) !== 20) {
            throw new RuntimeException('report');
        }
        foreach ($data['items'] as $row) {
            if ($row->wallet_id !== $walletA) {
                throw new RuntimeException('tenant');
            }
        }
    }
    sort($times);
    $explain = DB::select('EXPLAIN SELECT id FROM transactions WHERE book_id=? AND occurred_on BETWEEN ? AND ? ORDER BY occurred_on DESC,id DESC LIMIT 20', [$bookA, '2018-01-01', '2026-12-31']);
    $password = getenv('NHAMINH_BACKUP_PASSWORD') ?: bin2hex(random_bytes(24));
    $start = microtime(true);
    $archive = DatabaseArchive::backup($root.'/backups', $password, true);
    $backupMs = round((microtime(true) - $start) * 1000, 2);
    $wrongRejected = false;
    try {
        Archive::unpack($archive, $root.'/wrong-password', bin2hex(random_bytes(24)));
    } catch (Throwable) {
        $wrongRejected = true;
    }
    if (! $wrongRejected) {
        throw new RuntimeException('wrong password');
    }
    $start = microtime(true);
    $restored = DatabaseArchive::restore($archive, $target, $root.'/restored', $password);
    $restoreMs = round((microtime(true) - $start) * 1000, 2);
    if (! hash_equals(hash_file('sha256', $root.'/source-private/demo.txt'), hash_file('sha256', $root.'/restored/private/demo.txt'))) {
        throw new RuntimeException('file');
    }
    $existingRejected = false;
    try {
        DatabaseArchive::restore($archive, $target, $root.'/rejected-existing', $password);
    } catch (Throwable) {
        $existingRejected = true;
    }
    if (! $existingRejected) {
        throw new RuntimeException('overwrite');
    }
    // Verify the restored schema through the real API on a loopback-only helper.
    $probe = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($probe, false);
    fclose($probe);
    $env = ['DB_CONNECTION' => 'mysql', 'DB_URL' => '', 'DB_HOST' => $c['host'], 'DB_PORT' => (string) $c['port'], 'DB_DATABASE' => $target, 'DB_USERNAME' => $c['username'], 'DB_PASSWORD' => $c['password'] ?? '', 'APP_ENV' => 'local', 'APP_DEBUG' => 'false', 'APP_KEY' => config('app.key'), 'APP_URL' => 'http://'.$address, 'APP_CONFIG_CACHE' => $root.'/unused-config.php', 'SESSION_SECURE_COOKIE' => 'false', 'SESSION_DOMAIN' => '127.0.0.1', 'SANCTUM_STATEFUL_DOMAINS' => $address, 'LOG_CHANNEL' => 'null', 'AUTOMATION_ENABLED' => 'false', 'PUSH_ENABLED' => 'false'];
    // Isolate the helper's complete storage tree as well as its restored DB.
    $storage = $root.'/helper-storage';
    mkdir($storage.'/framework/views', 0700, true);
    mkdir($storage.'/framework/cache/data', 0700, true);
    $router = $root.'/helper-router.php';
    file_put_contents($router, "<?php
\$_SERVER['LARAVEL_STORAGE_PATH']=getenv('LARAVEL_STORAGE_PATH');
require getenv('E2E_PUBLIC_INDEX');
");
    $env['LARAVEL_STORAGE_PATH'] = $storage;
    $env['E2E_PUBLIC_INDEX'] = base_path('public/index.php');
    // Laravel's local disk convention is <storage>/app/private.
    mkdir($storage.'/app/private/avatars', 0700, true);
    foreach (['demo.txt', $fixtures['avatar_path']] as $file) {
        if (! copy($root.'/restored/private/'.$file, $storage.'/app/private/'.$file)) {
            throw new RuntimeException('helper private storage');
        }
    }
    $server = new Process([PHP_BINARY, '-S', $address, $router], base_path(), $env);
    $server->disableOutput();
    $server->start();
    $client = new Client(['base_uri' => 'http://'.$address, 'cookies' => true, 'http_errors' => false, 'timeout' => 20, 'headers' => ['Accept' => 'application/json', 'Origin' => 'http://'.$address, 'Referer' => 'http://'.$address.'/']]);
    $ready = false;
    for ($i = 0; $i < 40; $i++) {
        try {
            if ($client->get('/api/v1/health')->getStatusCode() === 200) {
                $ready = true;
                break;
            }
        } catch (Throwable) {
        }usleep(100000);
    }
    if (! $ready) {
        throw new RuntimeException('helper');
    }
    $client->get('/sanctum/csrf-cookie');
    $jar = $client->getConfig('cookies');
    $token = $jar->getCookieByName('XSRF-TOKEN')?->getValue();
    if (! $token) {
        throw new RuntimeException('csrf cookie');
    }
    $login = $client->post('/api/v1/login', ['headers' => ['X-XSRF-TOKEN' => urldecode($token)], 'json' => ['email' => 'a@example.test', 'password' => $fakePassword]]);
    if ($login->getStatusCode() >= 300) {
        throw new RuntimeException('restored login');
    }
    $profile = json_decode((string) $client->get('/api/v1/me')->getBody(), true);
    if (($profile['user']['id'] ?? null) !== 1) {
        throw new RuntimeException('restored identity');
    }
    if ($client->get('/api/v1/finance/personal/2?from=2018-01-01&to=2026-12-31')->getStatusCode() !== 404) {
        throw new RuntimeException('restored idor');
    }
    $other = new Client(['base_uri' => 'http://'.$address, 'cookies' => true, 'http_errors' => false, 'timeout' => 20, 'headers' => ['Accept' => 'application/json', 'Origin' => 'http://'.$address, 'Referer' => 'http://'.$address.'/']]);
    $moduleChecks = RehearsalFixtures::verify($client, $other, $fixtures, $fakePasswordB);
    $report = ['module_checks' => $moduleChecks, 'helper_storage_isolated' => true, 'source' => $source, 'restored' => $target, 'transactions' => 100000, 'authorized_rows' => 90000, 'seed_ms' => $seedMs, 'report_ms' => $times, 'report_median_ms' => $times[2], 'index' => $explain[0]->key ?? null, 'backup_ms' => $backupMs, 'restore_ms' => $restoreMs, 'archive_bytes' => filesize($archive), 'restore' => $restored, 'wrong_password_rejected' => $wrongRejected, 'existing_schema_rejected' => $existingRejected, 'private_file_sha256_verified' => true, 'restored_api_login' => true, 'restored_api_idor' => true, 'peak_memory_bytes' => memory_get_peak_usage(true), 'production_touched' => false];
    file_put_contents($root.'/report.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
} catch (Throwable $e) {
    file_put_contents($root.'/report.json', json_encode(['status' => 'failed', 'source' => $source, 'restored' => $target, 'error_type' => get_class($e), 'error_file' => basename($e->getFile()), 'error_line' => $e->getLine(), 'production_touched' => false], JSON_PRETTY_PRINT));
    echo 'Rehearsal failed: '.get_class($e).' at '.basename($e->getFile()).':'.$e->getLine()."\n";
    $failed = true;
} finally {
    if ($server) {
        $server->stop();
    }
}
exit(isset($failed) ? 1 : 0);
