<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CountdownsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/households/1/countdowns';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->login(1);
    }

    private function login(int $id): void
    {
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail($id), 'web');
    }

    private function data(array $extra = []): array
    {
        return $extra + ['name' => 'Cột mốc demo', 'target_on' => '2026-12-20', 'category' => 'celebration', 'note' => 'Nội dung giả'];
    }

    public function test_vietnam_date_boundary_leap_day_and_filters(): void
    {
        $this->travelTo(Carbon::parse('2024-02-28 17:01:00', 'UTC'));
        $url = self::URL;
        foreach (['2024-02-28', '2024-02-29', '2024-03-01'] as $date) {
            $this->postJson($url, $this->data(['target_on' => $date]))->assertNoContent();
        }
        $this->getJson($url)->assertJsonPath('today', '2024-02-29')->assertJsonCount(2, 'items')->assertJsonPath('items.0.days', 0)->assertJsonPath('items.1.days', 1);
        $this->getJson($url.'?status=past')->assertJsonCount(1, 'items')->assertJsonPath('items.0.days', -1);
        $this->getJson($url.'?status=all&q=demo')->assertJsonCount(3, 'items');
        $this->postJson($url, $this->data(['target_on' => '2023-02-29']))->assertUnprocessable();
        $this->travelBack();
    }

    public function test_permissions_tenant_membership_and_version(): void
    {
        $url = self::URL;
        $this->postJson($url, $this->data())->assertNoContent();
        $this->login(2);
        $this->getJson($url.'?status=all')->assertJsonCount(1, 'items');
        $this->putJson($url.'/1', ['version' => 1] + $this->data())->assertForbidden();
        $this->deleteJson($url.'/1', ['version' => 1])->assertForbidden();
        $this->postJson($url, $this->data())->assertNoContent();
        $this->putJson($url.'/2', ['version' => 1] + $this->data(['name' => 'Sửa demo']))->assertNoContent();
        $this->putJson($url.'/2', ['version' => 1] + $this->data())->assertConflict();
        $this->login(1);
        $this->deleteJson($url.'/2', ['version' => 2])->assertNoContent();
        $this->postJson('/api/v1/households/3/countdowns', $this->data())->assertForbidden();
        $this->login(3);
        $this->getJson($url)->assertNotFound();
        $this->putJson($url.'/1', ['version' => 1] + $this->data())->assertNotFound();
        $this->deleteJson($url.'/1', ['version' => 1])->assertNotFound();
        $this->login(2);
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->update(['role' => 'viewer']);
        $this->getJson($url.'?status=all')->assertJsonCount(1, 'items');
        $this->postJson($url, $this->data())->assertForbidden();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->delete();
        $this->getJson($url)->assertNotFound();
        $this->assertStringNotContainsString('Nội dung giả', DB::table('audit_logs')->get()->toJson());
    }
}
