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

    public function send(string $encrypted, int $id): int
    {
        $web = new WebPush(['VAPID' => ['subject' => config('reminders.subject'), 'publicKey' => config('reminders.public'), 'privateKey' => config('reminders.private')]], ['TTL' => 1800], new Client(($this->options ?? []) + ['timeout' => 5, 'allow_redirects' => false]));
        $sub = json_decode(Crypt::decryptString($encrypted), true, flags: JSON_THROW_ON_ERROR);
        $report = $web->sendOneNotification(Subscription::create($sub + ['contentEncoding' => 'aes128gcm']), json_encode(['tag' => hash('sha256', 'notice-'.$id)]));

        return $report->getResponse()?->getStatusCode() ?? 0;
    }
}
