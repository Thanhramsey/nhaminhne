<?php

namespace App\Reminders;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Crypt;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class Push
{
    public static function enabled(): bool
    {
        return config('reminders.automation') && config('reminders.push') && config('reminders.public') && config('reminders.private') && config('reminders.subject');
    }

    public function __construct(private ?array $options = null) {}

    public static function prepareCrypto(): void
    {
        $path = config('reminders.openssl_config');
        if (PHP_OS_FAMILY === 'Windows' && !getenv('OPENSSL_CONF') && is_string($path) && is_file($path)) {
            putenv('OPENSSL_CONF='.$path);
        }
    }

    public function send(string $encrypted, int $id, bool $test = false): int
    {
        return $this->transmit($encrypted, $id, $test ? 'test' : 'reminder');
    }

    public function sendChild(string $encrypted, int $id): int
    {
        return $this->transmit($encrypted, $id, 'child');
    }

    public function sendLunar(string $encrypted, int $id): int
    {
        return $this->transmit($encrypted, $id, 'lunar');
    }

    private function transmit(string $encrypted, int $id, string $kind): int
    {
        self::prepareCrypto();
        $web = new WebPush(['VAPID' => ['subject' => config('reminders.subject'), 'publicKey' => config('reminders.public'), 'privateKey' => config('reminders.private')]], ['TTL' => 1800], new Client(($this->options ?? []) + ['timeout' => 5, 'allow_redirects' => false]));
        $sub = json_decode(Crypt::decryptString($encrypted), true, flags: JSON_THROW_ON_ERROR);
        $report = $web->sendOneNotification(Subscription::create($sub + ['contentEncoding' => 'aes128gcm']), json_encode(['tag' => hash('sha256', ($kind === 'reminder' ? 'notice-' : $kind.'-').$id), 'kind' => $kind]));

        return $report->getResponse()?->getStatusCode() ?? 0;
    }
}
