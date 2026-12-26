<?php

use App\Operations\DatabaseArchive;
use App\Operations\Readiness;
use App\Reminders\Batch;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

require __DIR__.'/push-console.php';
require __DIR__.'/comics-console.php';
require __DIR__.'/epub-console.php';

Schedule::call(fn () => \App\Profiles\ChildVideoParts::prune())->daily();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('reminders:run', function (Batch $batch) {
    $batch->run();
})->purpose('Process one batch of calendar reminders');
Schedule::command('reminders:run')->everyFiveMinutes()->when(fn () => config('reminders.automation'))->withoutOverlapping(10);

Artisan::command('ops:check', function () {
    $checks = Readiness::checks();
    $this->line(json_encode(['checks' => $checks, 'hosting_verified' => false, 'devices_verified' => false], JSON_PRETTY_PRINT));

    return in_array(false, $checks, true) ? 1 : 0;
})->purpose('Check configuration without printing secrets');

Artisan::command('ops:backup {--directory=} {--demo}', function () {
    try {
        $password = getenv('NHAMINH_BACKUP_PASSWORD') ?: '';
        $path = DatabaseArchive::backup((string) $this->option('directory'), $password, (bool) $this->option('demo'));
        $this->line(json_encode(['backup' => $path, 'sha256' => hash_file('sha256', $path)]));

        return 0;
    } catch (Throwable) {
        $this->error('Backup thất bại. Kiểm tra maintenance, MySQL CLI, thư mục riêng và mật khẩu môi trường >=20 ký tự. Chi tiết nhạy cảm không được in.');

        return 1;
    }
})->purpose('Create an encrypted MySQL/private-files backup');

Artisan::command('ops:restore-sandbox {archive} {--target=} {--directory=}', function () {
    try {
        $result = DatabaseArchive::restore($this->argument('archive'), (string) $this->option('target'), (string) $this->option('directory'), getenv('NHAMINH_BACKUP_PASSWORD') ?: '');
        $this->line(json_encode($result));

        return 0;
    } catch (Throwable) {
        $this->error('Khôi phục thử thất bại; không ghi đè schema cũ. Kiểm tra archive, mật khẩu, thư mục/schema đích mới và quyền MySQL. Đích thử có thể được giữ lại để kiểm tra.');

        return 1;
    }
})->purpose('Restore only to a new isolated local MySQL schema');
