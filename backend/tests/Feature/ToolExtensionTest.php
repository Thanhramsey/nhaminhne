<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ToolExtensionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::findOrFail(1), 'web');
    }

    public function test_multi_reminders_and_cascade(): void
    {
        $url = '/api/v1/tools/household/1/assets';
        $body = ['name' => 'Demo', 'details' => [], 'reminders' => [
            ['label' => 'Bảo hành', 'date' => '2027-01-01', 'recurrence' => 'once'],
            ['label' => 'Bảo dưỡng', 'date' => '2026-12-01', 'recurrence' => 'yearly']]];
        $this->postJson($url, $body)->assertCreated();
        $this->getJson($url.'/1')->assertJsonCount(2, 'reminders');
        $this->assertDatabaseCount('events', 2);
        $this->putJson($url.'/1', ['version' => 1] + $body)->assertNoContent();
        $this->assertDatabaseCount('events', 2);
        $this->deleteJson($url.'/1', ['version' => 1])->assertConflict();
        $this->deleteJson($url.'/1', ['version' => 2])->assertNoContent();
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('tool_reminders', 0);
    }

    public function test_payment_advances_anchored_cycle_and_reverses_latest(): void
    {
        $url = '/api/v1/tools/personal/1/bills';
        $this->postJson($url, ['name' => 'Demo', 'details' => ['due' => '2026-01-31', 'period' => 1], 'reminder' => ['label' => 'Demo', 'date' => '2026-01-31', 'recurrence' => 'monthly']])->assertCreated();
        $data = ['day' => '2026-01-01', 'kind' => 'payment', 'amount' => 100, 'request_id' => (string) Str::uuid()];
        $this->postJson($url.'/1/logs', $data)->assertNoContent();
        $this->getJson($url.'/1')->assertJsonPath('record.details.due', '2026-02-28')->assertJsonPath('reminder.starts_on', '2026-02-28')->assertJsonPath('reminder.recurrence', 'once');
        $this->postJson($url.'/1/logs', $data)->assertConflict();
        $this->postJson($url.'/1/logs', ['request_id' => (string) Str::uuid()] + $data)->assertNoContent();
        $this->getJson($url.'/1')->assertJsonPath('record.details.due', '2026-03-31');
        $this->deleteJson($url.'/1/logs/1', ['version' => 1])->assertConflict();
        $this->putJson($url.'/1/logs/2', ['version' => 1, 'amount' => 200, 'note' => 'Demo'])->assertNoContent();
        $this->deleteJson($url.'/1/logs/2', ['version' => 1])->assertConflict();
        $this->deleteJson($url.'/1/logs/2', ['version' => 2])->assertNoContent();
        $this->getJson($url.'/1')->assertJsonPath('record.details.due', '2026-02-28');
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail(2), 'web');
        $this->deleteJson($url.'/1', ['version' => 4])->assertNotFound();
    }
}
