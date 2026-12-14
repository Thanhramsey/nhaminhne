<?php

namespace Tests\Feature;

use App\Models\User;
use App\Reminders\Push;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\VAPID;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/calendar/household/1/';

    private const PUSH = '/api/v1/push-subscriptions';

    private array $device;

    private function login(int $id): void
    {
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail($id), 'web');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->login(1);
        $this->travelTo(now('UTC')->setDate(2026, 12, 14)->setTime(3, 0));
        config(['reminders.automation' => false, 'reminders.push' => false]);
        $this->postJson(self::BASE.'events', ['title' => 'Demo', 'starts_on' => '2026-12-14', 'lead_days' => 0, 'recurrence' => 'once', 'missing_policy' => 'last', 'leap_policy' => 'both'])->assertCreated();
    }

    public function test_fallback_scope_snooze_and_read(): void
    {
        $url = self::BASE.'notifications';
        $this->artisan('reminders:run')->assertSuccessful();
        $this->assertDatabaseCount('inbox_items', 0);
        $id = $this->postJson($url)->assertJsonPath('unread', 1)->json('items.0.id');
        $this->postJson($url)->assertJsonCount(1, 'items');
        $this->login(3);
        $this->postJson($url)->assertNotFound();
        $this->login(2);
        $this->putJson($url.'/'.$id)->assertNotFound();
        $this->postJson('/api/v1/calendar/personal/1/notifications')->assertNotFound();
        $this->postJson($url)->assertJsonPath('unread', 1);
        $this->login(1);
        $this->putJson($url.'/'.$id)->assertNoContent();
        $this->postJson($url)->assertJsonPath('unread', 0);
        $this->putJson(self::BASE.'events/1/reminder', ['date' => '2026-12-14', 'action' => 'snooze'])->assertNoContent();
        $this->travel(15)->hours();
        $this->postJson($url)->assertJsonPath('unread', 1)->assertJsonPath('items.0.due_on', '2026-12-15');
        $this->putJson(self::BASE.'events/1/reminder', ['date' => '2026-12-14', 'action' => 'done'])->assertNoContent();
        $this->postJson($url)->assertJsonPath('unread', 0);
    }

    public function test_viewer_lunar_notice_is_personal_and_scoped(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 2, 14)->setTime(3, 0));
        $base = '/api/v1/calendar/family_group/1/';
        $this->postJson($base.'events', ['title' => 'Demo', 'starts_on' => '2025-01-29', 'lead_days' => 3, 'recurrence' => 'lunar', 'missing_policy' => 'last', 'leap_policy' => 'regular'])->assertCreated();
        $url = $base.'notifications';
        $other = $this->postJson($url)->assertJsonPath('items.0.occurrence', '2026-02-17')->json('items.0.id');
        $this->login(3);
        $mine = $this->postJson($url)->assertJsonPath('unread', 1)->json('items.0.id');
        $this->putJson($url.'/'.$other)->assertNotFound();
        $this->putJson('/api/v1/calendar/personal/3/notifications/'.$mine)->assertNotFound();
        $this->putJson($url.'/'.$mine)->assertNoContent();
        $this->login(1);
        $this->postJson($url)->assertJsonPath('unread', 1);
    }

    private function setupPush(int ...$codes): MockHandler
    {
        $keys = VAPID::createVapidKeys();
        config(['reminders.automation' => true, 'reminders.push' => true, 'reminders.public' => $keys['publicKey'], 'reminders.private' => $keys['privateKey'], 'reminders.subject' => 'mailto:demo@example.test']);
        $mock = new MockHandler(array_map(fn ($code) => new Response($code), $codes));
        $this->app->instance(Push::class, new Push(['handler' => $mock]));
        $this->device = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/demo', 'keys' => ['p256dh' => VAPID::createVapidKeys()['publicKey'], 'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=')]];
        $this->postJson(self::PUSH, $this->device)->assertNoContent();

        return $mock;
    }

    public function test_push_retries_no_duplicates_expired_devices_and_ownership(): void
    {
        $this->postJson(self::PUSH)->assertStatus(503);
        $http = $this->setupPush(503, 201, 404, 410);
        $this->postJson(self::PUSH, ['endpoint' => 'https://localhost/test'] + $this->device)->assertUnprocessable();
        $this->login(2);
        $this->postJson(self::PUSH, $this->device)->assertStatus(409);
        $this->deleteJson(self::PUSH, ['fingerprint' => hash('sha256', $this->device['endpoint'])])->assertNoContent();
        $this->login(1);
        $this->artisan('reminders:run')->assertSuccessful();
        $this->assertDatabaseHas('notification_deliveries', ['status' => 'pending', 'http_status' => 503]);
        $this->artisan('reminders:run')->assertSuccessful();
        $this->assertCount(3, $http);
        $this->travel(6)->minutes();
        $this->artisan('reminders:run')->assertSuccessful();
        $this->artisan('reminders:run')->assertSuccessful();
        $this->assertDatabaseHas('notification_deliveries', ['status' => 'sent', 'attempts' => 2]);
        foreach ([1, 2] as $i) {
            $this->postJson(self::PUSH, ['endpoint' => $this->device['endpoint'].$i] + $this->device)->assertNoContent();
            $this->artisan('reminders:run')->assertSuccessful();
            $this->assertDatabaseCount('push_subscriptions', 1);
        }
        $this->assertCount(0, $http);
        $this->assertDatabaseCount('notification_deliveries', 1);
        $this->deleteJson(self::PUSH, ['fingerprint' => hash('sha256', $this->device['endpoint'])])->assertNoContent();
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_retry_limit_and_done_suppression(): void
    {
        $http = $this->setupPush(500, 500, 500, 201);
        foreach ([0, 5, 10, 20] as $minutes) {
            if ($minutes) {
                $this->travel($minutes)->minutes();
            }
            $this->artisan('reminders:run')->assertSuccessful();
        }
        $this->assertDatabaseHas('notification_deliveries', ['status' => 'failed', 'attempts' => 3]);
        $this->putJson(self::BASE.'events/1/reminder', ['date' => '2026-12-14', 'action' => 'done'])->assertNoContent();
        $this->postJson(self::PUSH, ['endpoint' => $this->device['endpoint'].'2'] + $this->device)->assertNoContent();
        $this->artisan('reminders:run')->assertSuccessful();
        $this->assertCount(1, $http);
    }

    public function test_removed_member_cannot_receive_retry(): void
    {
        $this->login(2);
        $http = $this->setupPush(429, 201);
        $this->artisan('reminders:run')->assertSuccessful();
        DB::table('household_members')->where('user_id', 2)->where('household_id', 1)->delete();
        $this->travel(6)->minutes();
        $this->artisan('reminders:run')->assertSuccessful();
        $this->assertCount(1, $http);
        $this->postJson(self::BASE.'notifications')->assertNotFound();
        $this->postJson('/api/v1/logout')->assertNoContent();
        $this->assertDatabaseCount('push_subscriptions', 0);
    }
}
