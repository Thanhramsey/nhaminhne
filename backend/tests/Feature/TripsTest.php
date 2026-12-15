<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TripsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/households/1/trips';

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

    private function trip(): array
    {
        return ['name' => 'Về quê demo', 'starts_on' => '2026-12-20', 'destination' => 'Điểm demo', 'note' => 'Ghi chú demo', 'items' => [['id' => (string) Str::uuid(), 'text' => 'Đồ demo', 'checked' => false], ['id' => (string) Str::uuid(), 'text' => 'Khóa cửa demo', 'checked' => false]]];
    }

    public function test_collaboration_versions_and_creator_permissions(): void
    {
        $url = self::URL;
        $trip = $this->trip();
        $this->postJson($url, $trip)->assertNoContent();
        $this->getJson($url.'?q=Điểm')->assertJsonCount(1, 'items')->assertJsonPath('items.0.items.0.checked', false)->assertHeader('Cache-Control', 'no-store, private');
        $this->login(2);
        $this->getJson($url)->assertJsonCount(1, 'items');
        $item = $trip['items'][0]['id'];
        $this->patchJson($url.'/1/items/'.$item, ['version' => 1, 'checked' => true])->assertNoContent();
        $this->patchJson($url.'/1/items/'.$item, ['version' => 1, 'checked' => false])->assertConflict();
        $this->putJson($url.'/1', ['version' => 2] + $trip)->assertForbidden();
        $this->deleteJson($url.'/1', ['version' => 2])->assertForbidden();
        $this->getJson($url)->assertJsonPath('items.0.items.0.checked', true);
        $this->login(1);
        $this->putJson($url.'/1', ['version' => 1] + $trip)->assertConflict();
        $trip['items'][0]['checked'] = true;
        $trip['name'] = 'Du lịch demo';
        $this->putJson($url.'/1', ['version' => 2] + $trip)->assertNoContent();
        $this->deleteJson($url.'/1', ['version' => 3])->assertNoContent();
        $this->assertDatabaseCount('trip_checklists', 0);
        $this->assertStringNotContainsString('Khóa cửa demo', DB::table('audit_logs')->get()->toJson());
    }

    public function test_tenant_viewer_and_revocation(): void
    {
        $trip = $this->trip();
        $url = self::URL;
        $this->postJson($url, $trip)->assertNoContent();
        $this->postJson('/api/v1/households/3/trips', $trip)->assertForbidden();
        $this->login(3);
        $this->getJson($url)->assertNotFound();
        $this->putJson($url.'/1', ['version' => 1] + $trip)->assertNotFound();
        $this->deleteJson($url.'/1', ['version' => 1])->assertNotFound();
        $this->patchJson($url.'/1/items/'.$trip['items'][0]['id'], ['version' => 1, 'checked' => true])->assertNotFound();
        $this->login(2);
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->update(['role' => 'viewer']);
        $this->getJson($url)->assertJsonCount(1, 'items');
        $this->patchJson($url.'/1/items/'.$trip['items'][0]['id'], ['version' => 1, 'checked' => true])->assertForbidden();
        $this->postJson($url, $trip)->assertForbidden();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->delete();
        $this->getJson($url)->assertNotFound();
    }

    public function test_invalid_items_and_unknown_item_do_not_change_trip(): void
    {
        $trip = $this->trip();
        $url = self::URL;
        $this->postJson($url, $trip)->assertNoContent();
        $this->patchJson($url.'/1/items/'.Str::uuid(), ['version' => 1, 'checked' => true])->assertNotFound();
        $this->patchJson($url.'/1/items/'.$trip['items'][0]['id'], ['version' => 1, 'checked' => 'yes'])->assertUnprocessable();
        foreach ([[], array_fill(0, 81, $trip['items'][0]), [$trip['items'][0], $trip['items'][0]]] as $items) {
            $this->putJson($url.'/1', ['version' => 1, 'items' => $items] + $trip)->assertUnprocessable();
        }
        $this->putJson($url.'/1', ['version' => 1, 'starts_on' => '2026-02-30'] + $trip)->assertUnprocessable();
        $this->getJson($url)->assertJsonPath('items.0.version', 1)->assertJsonPath('items.0.items.0.checked', false);
    }
}
