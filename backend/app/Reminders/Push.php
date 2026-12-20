<?php

namespace App\Reminders;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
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
        $sub = json_decode(Crypt::decryptString($encrypted), true, flags: JSON_THROW_ON_ERROR);
        $content = $kind === 'test' ? [] : $this->content($sub['endpoint'], $id, $kind);
        return $this->publish($sub, $kind, ($kind === 'reminder' ? 'notice-' : $kind.'-').$id, $content, 1800);
    }

    public function personal(object $device, string $kind, string $tag, \Closure $content): int
    {
        $sub = json_decode(Crypt::decryptString($device->encrypted_subscription), true, flags: JSON_THROW_ON_ERROR);
        $valid = DB::table('push_subscriptions as d')->join('users as u', 'u.id', '=', 'd.user_id')
            ->where('d.id', $device->id)->where('d.user_id', $device->user_id)
            ->where('d.fingerprint', hash('sha256', $sub['endpoint']))->whereNull('u.deleted_at')->exists();
        if (!$valid || !($message = $content())) return 204;
        return $this->publish($sub, $kind, $tag, [
            'title' => $this->text($message['title'], 160), 'body' => $this->text($message['body'], 200),
        ], $message['ttl']);
    }

    private function publish(array $sub, string $kind, string $tag, array $content, int $ttl): int
    {
        self::prepareCrypto();
        $web = new WebPush(['VAPID' => ['subject' => config('reminders.subject'), 'publicKey' => config('reminders.public'), 'privateKey' => config('reminders.private')]], ['TTL' => $ttl], new Client(($this->options ?? []) + ['timeout' => 5, 'allow_redirects' => false]));
        $report = $web->sendOneNotification(Subscription::create($sub + ['contentEncoding' => 'aes128gcm']), json_encode(['tag' => hash('sha256', $tag), 'kind' => $kind] + $content));

        return $report->getResponse()?->getStatusCode() ?? 0;
    }

    private function content(string $endpoint, int $id, string $kind): array
    {
        // Resolve the current recipient by the indexed device fingerprint, never by an unscoped notice ID.
        $user = DB::table('push_subscriptions as d')->join('users as u', 'u.id', '=', 'd.user_id')->where('d.fingerprint', hash('sha256', $endpoint))->whereNull('u.deleted_at')->value('u.id');
        if (!$user) throw new \RuntimeException('Notification recipient unavailable.');
        if ($kind === 'child') {
            $notice = ChildNotices::visible((int) $user)->where('n.id', $id)->whereNull('n.read_at')->where('n.created_at', '>=', now()->subDay())->first(['p.name as child_name', 'r.title', 'r.recorded_on']);
            if (!$notice) throw new \RuntimeException('Notification unavailable.');
            return ['childNoticeId' => $id, 'title' => $this->text('Nhật ký · '.$notice->child_name, 160), 'body' => $this->text($notice->title, 200)."\nNgày nhật ký ".$this->date($notice->recorded_on)];
        }
        $notice = Inbox::entries((int) $user)->join('events as e', 'e.id', '=', 'inbox_items.event_id')->where('inbox_items.id', $id)->whereNull('inbox_items.read_at')->where('inbox_items.due_on', Inbox::today()->toDateString())->first(['e.id as event_id', 'e.title', 'e.reminder_time', 'e.lead_days', 'inbox_items.occurrence', 'inbox_items.due_on']);
        if (!$notice || $notice->lead_days === null || $notice->reminder_time > now('Asia/Ho_Chi_Minh')->format('H:i')) throw new \RuntimeException('Notification unavailable.');
        $state = DB::table('reminder_states')->where(['event_id' => $notice->event_id, 'user_id' => $user, 'occurrence' => $notice->occurrence])->first();
        if ($state?->done || ($state?->snooze_until && $state->snooze_until > $notice->due_on)) throw new \RuntimeException('Notification unavailable.');
        if ($kind === 'lunar' && !DB::table('lunar_reminder_events')->where(['user_id' => $user, 'event_id' => $notice->event_id])->exists()) throw new \RuntimeException('Notification unavailable.');
        return ['title' => $this->text($notice->title, 160), 'body' => 'Ngày '.$this->date($notice->occurrence).' · Nhắc '.$this->date($notice->due_on).' lúc '.$notice->reminder_time.' (giờ Việt Nam)'];
    }

    private function text(string $value, int $max): string
    {
        return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value)), 0, $max);
    }

    private function date(string $value): string
    {
        return implode('/', array_reverse(explode('-', substr($value, 0, 10))));
    }
}
