<?php

use App\Reminders\PushStatus;
use App\Reminders\Push;
use Illuminate\Support\Facades\Artisan;
use Minishlink\WebPush\VAPID;

Artisan::command('push:status', function () {
    $this->line(json_encode(PushStatus::read(), JSON_PRETTY_PRINT));
})->purpose('Show push readiness without secrets or user data');

Artisan::command('push:setup {--subject=} {--enable}', function () {
    // Configuration only: never sends notifications or starts a scheduler.
    if (!app()->environment('local')) {
        $this->error('Chỉ cấu hình tự động trên local. Hosting dùng quy trình docs/PUSH.md.');
        return 1;
    }
    $subject = $this->option('subject') ?: config('reminders.subject');
    $valid = is_string($subject) && strpbrk($subject, "\r\n\"'\\") === false
        && ((str_starts_with($subject, 'https://') && filter_var($subject, FILTER_VALIDATE_URL) && !in_array(parse_url($subject, PHP_URL_HOST), ['localhost', '127.0.0.1'], true))
            || (str_starts_with($subject, 'mailto:') && filter_var(substr($subject, 7), FILTER_VALIDATE_EMAIL)));
    if (!$valid) {
        $this->error('Cần --subject là URL HTTPS hợp lệ của ứng dụng hoặc mailto liên hệ vận hành.');
        return 1;
    }
    $path = app()->environmentFilePath();
    if (!is_file($path) || !is_writable($path)) {
        $this->error('Không thể cập nhật tệp cấu hình local.');
        return 1;
    }
    try {
        $public = config('reminders.public');
        $private = config('reminders.private');
        if ((bool) $public !== (bool) $private) {
            $this->error('Khóa Push đang thiếu một phần; không tự thay khóa đang sử dụng.');
            return 1;
        }
        if (!$public) {
            Push::prepareCrypto();
            $keys = VAPID::createVapidKeys();
            $public = $keys['publicKey'];
            $private = $keys['privateKey'];
        }
        $env = file_get_contents($path);
        $values = ['VAPID_SUBJECT' => $subject, 'VAPID_PUBLIC_KEY' => $public, 'VAPID_PRIVATE_KEY' => $private];
        $openssl = getenv('OPENSSL_CONF');
        if (PHP_OS_FAMILY === 'Windows' && is_string($openssl) && is_file($openssl)) {
            $values['PUSH_OPENSSL_CONF'] = str_replace('\\', '/', $openssl);
        }
        if ($this->option('enable')) {
            $values += ['PUSH_ENABLED' => 'true', 'AUTOMATION_ENABLED' => 'true'];
        }
        foreach ($values as $key => $value) {
            $line = $key.'="'.$value.'"';
            $env = preg_match('/^'.preg_quote($key, '/').'=/m', $env)
                ? preg_replace_callback('/^'.preg_quote($key, '/').'=.*$/m', fn () => $line, $env)
                : rtrim($env).PHP_EOL.$line.PHP_EOL;
        }
        if (file_put_contents($path, $env, LOCK_EX) === false) throw new RuntimeException();
        Artisan::call('config:clear');
        $this->info('Đã lưu cấu hình Push; không in khóa và chưa gửi thông báo.');
        $this->line('Kiểm tra: php artisan push:status. Chạy local: php artisan schedule:work.');
        return 0;
    } catch (\Throwable) {
        $this->error('Chưa hoàn tất cấu hình Push; không xuất nội dung cấu hình hoặc secret.');
        return 1;
    }
})->purpose('Generate and preserve local VAPID configuration without printing keys');
