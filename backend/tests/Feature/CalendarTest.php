<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private const EVENT = ['title' => 'Demo', 'starts_on' => '2025-07-24', 'recurrence' => 'lunar', 'missing_policy' => 'last', 'leap_policy' => 'both', 'lead_days' => 3];

    private const RANGE = '?from=2025-07-01&to=2025-08-31';

    private function loginAs(int $id): void
    {
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail($id), 'web');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->loginAs(1);
    }

    public function test_boundaries_and_role_checks(): void
    {
        $own = '/api/v1/calendar/personal/1/events';
        $group = '/api/v1/calendar/family_group/1/events';
        $home = '/api/v1/calendar/household/1/events';
        foreach ([$own, $group, $home] as $url) {
            $this->postJson($url, self::EVENT + ['household_id' => 2])->assertCreated();
        }
        $this->getJson($own.self::RANGE)->assertJsonCount(1, 'events')->assertJsonPath('events.0.household_id', null);
        $this->loginAs(2);
        foreach ([$own, '/api/v1/calendar/household/3/events'] as $url) {
            $this->getJson($url.self::RANGE)->assertNotFound();
            $this->postJson($url, self::EVENT)->assertNotFound();
            $this->putJson($url.'/1', self::EVENT)->assertNotFound();
            $this->deleteJson($url.'/1')->assertNotFound();
            $this->putJson($url.'/1/reminder', ['date' => '2025-07-24', 'action' => 'done'])->assertNotFound();
        }
        $this->deleteJson($home.'/2')->assertNotFound();
        $this->putJson($home.'/3', self::EVENT)->assertForbidden();
        $this->deleteJson($home.'/3')->assertForbidden();
        $this->postJson($home, self::EVENT)->assertCreated();
        $this->putJson($home.'/4', ['title' => 'Demo 2'] + self::EVENT)->assertNoContent();
        $this->deleteJson($home.'/4')->assertNoContent();
        $this->loginAs(3);
        $this->getJson($home.self::RANGE)->assertNotFound();
        $this->getJson($group.self::RANGE)->assertJsonPath('events.0.editable', false);
        $this->postJson($group, self::EVENT)->assertForbidden();
        $this->deleteJson($group.'/2')->assertForbidden();
        $this->assertDatabaseCount('events', 3);
    }

    public function test_lunar_rules_and_missing_day(): void
    {
        $url = '/api/v1/calendar/personal/1/events';
        $this->postJson($url, self::EVENT)->assertCreated();
        $this->getJson($url.self::RANGE)->assertOk()->assertJsonPath('events.0.occurrences.0.date', '2025-07-24')->assertJsonPath('events.0.occurrences.1.date', '2025-08-22')->assertJsonPath('events.0.occurrences.1.remind', '2025-08-19');
        foreach ([['regular', 'last', '2025-07-24'], ['leap', 'last', '2025-08-22'], ['both', 'skip', '2025-07-24']] as [$leap,$missing,$expected]) {
            $this->putJson($url.'/1', ['missing_policy' => $missing, 'leap_policy' => $leap] + self::EVENT)->assertNoContent();
            $this->getJson($url.self::RANGE)->assertJsonCount(1, 'events.0.occurrences')->assertJsonPath('events.0.occurrences.0.date', $expected);
        }
        $this->putJson($url.'/1', ['starts_on' => '2025-01-29', 'leap_policy' => 'regular'] + self::EVENT)->assertNoContent();
        $this->getJson($url.'?from=2026-02-01&to=2026-02-28')->assertJsonPath('events.0.occurrences.0.date', '2026-02-17');
    }

    public function test_february_weekly_monthly_and_year_boundary(): void
    {
        $url = '/api/v1/calendar/personal/1/events';
        foreach ([['monthly', '2024-01-31'], ['yearly', '2024-02-29'], ['weekly', '2025-02-21'], ['once', '2026-01-01']] as [$repeat,$start]) {
            $this->postJson($url, ['recurrence' => $repeat, 'starts_on' => $start] + self::EVENT)->assertCreated();
        }
        $this->getJson($url.'?from=2025-02-28&to=2025-02-28')->assertJsonCount(3, 'events');
        $this->getJson($url.'?from=2025-12-29&to=2025-12-29')->assertJsonPath('events.0.occurrences.0.date', '2026-01-01');
        $this->getJson($url.'?from=2025-01-01&to=2026-01-01')->assertUnprocessable();
        $this->postJson($url, ['starts_on' => '2025-02-29'] + self::EVENT)->assertUnprocessable();
    }

    public function test_reminders_are_per_person_and_per_occurrence(): void
    {
        $this->travelTo(now()->parse('2025-07-21 17:01:00 UTC'));
        $url = '/api/v1/calendar/household/1/events';
        $this->postJson($url, self::EVENT)->assertCreated();
        $path = $url.'/1/reminder';
        $this->putJson($path, ['date' => '2025-07-25', 'action' => 'done'])->assertUnprocessable();
        $this->putJson($path, ['date' => '2025-07-24', 'action' => 'snooze'])->assertNoContent();
        $this->getJson($url.self::RANGE)->assertJsonPath('events.0.occurrences.0.remind', '2025-07-23');
        $this->putJson($path, ['date' => '2025-07-24', 'action' => 'done'])->assertNoContent();
        $this->assertDatabaseCount('reminder_states', 1);
        $this->getJson($url.self::RANGE)->assertJsonPath('events.0.occurrences.0.done', true)->assertJsonPath('events.0.occurrences.1.done', false);
        $this->loginAs(2);
        $this->getJson($url.self::RANGE)->assertJsonPath('events.0.occurrences.0.done', false);
        $this->loginAs(1);
        $this->deleteJson($url.'/1')->assertNoContent();
        $this->assertDatabaseCount('reminder_states', 0);
    }

    public function test_daily_without_reminder_and_scope_removal(): void
    {
        $url = '/api/v1/calendar/household/1/events';
        $this->postJson($url, ['recurrence' => 'daily', 'lead_days' => null] + self::EVENT)->assertCreated();
        $this->loginAs(2);
        $this->getJson($url.self::RANGE)->assertJsonCount(39, 'events.0.occurrences')->assertJsonPath('events.0.occurrences.0.remind', null);
        $this->putJson($url.'/1/reminder', ['date' => '2025-07-24', 'action' => 'done'])->assertNotFound();
        $this->loginAs(1);
        $this->deleteJson('/api/v1/spaces/household/1/members/2')->assertNoContent();
        $this->loginAs(2);
        $this->getJson($url.self::RANGE)->assertNotFound();
        $this->deleteJson($url.'/1')->assertNotFound();
    }
}
