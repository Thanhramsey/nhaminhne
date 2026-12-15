<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PantryTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/households/1/kitchen/pantry';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->login(1);
        $this->travelTo(Carbon::parse('2026-12-14 17:01:00', 'UTC'));
    }

    private function login(int $id): void
    {
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail($id), 'web');
    }

    private function lot(array $extra = []): array
    {
        return $extra + ['name' => 'Trứng', 'quantity' => 10, 'unit' => 'quả', 'expires_on' => '2026-12-18', 'location' => 'fridge', 'remind' => true, 'note' => 'Demo'];
    }

    public function test_expiry_reminder_and_consume_version(): void
    {
        $url = self::URL;
        $this->postJson($url, $this->lot())->assertNoContent();
        $this->getJson($url)->assertJsonPath('today', '2026-12-15')->assertJsonPath('items.0.status', 'soon');
        $this->assertDatabaseHas('events', ['household_id' => 1, 'lead_days' => 3, 'starts_on' => '2026-12-18']);
        $event = DB::table('pantry_items')->value('event_id');
        $this->putJson($url.'/1', ['version' => 1] + $this->lot())->assertNoContent();
        $this->assertDatabaseHas('pantry_items', ['event_id' => $event]);
        $this->postJson($url.'/1/consume', ['quantity' => 11, 'version' => 2])->assertUnprocessable();
        $this->postJson($url.'/1/consume', ['quantity' => 3, 'version' => 2])->assertNoContent();
        $this->postJson($url.'/1/consume', ['quantity' => 3, 'version' => 2])->assertConflict();
        $this->getJson($url)->assertJsonPath('items.0.quantity', 7);
        $this->postJson($url.'/1/consume', ['quantity' => 7, 'version' => 3])->assertNoContent();
        $this->getJson($url)->assertJsonPath('items.0.status', 'empty')->assertJsonPath('items.0.event_id', null);
        $this->assertDatabaseCount('events', 0);
    }

    public function test_future_meal_does_not_use_a_lot_expiring_earlier(): void
    {
        $base = '/api/v1/households/1/kitchen';
        $this->postJson($base.'/presets')->assertNoContent();
        $this->postJson(self::URL, $this->lot(['quantity' => 100, 'expires_on' => '2026-12-16']))->assertNoContent();
        $this->putJson($base.'/meals', ['recipe_id' => 1, 'day' => '2026-12-18', 'slot' => 'dinner'])->assertNoContent();
        $this->postJson($base.'/shopping/generate', ['week' => '2026-12-15', 'use_pantry' => true])->assertNoContent();
        $items = $this->getJson($base.'?week=2026-12-15')->json('shopping');
        $this->assertSame(3, collect($items)->firstWhere('name', 'Trứng')['quantity']);
    }

    public function test_scope_and_shared_member_permissions(): void
    {
        $url = self::URL;
        $this->postJson($url, $this->lot())->assertNoContent();
        $this->login(2);
        $this->putJson($url.'/1', ['version' => 1] + $this->lot(['quantity' => 5]))->assertNoContent();
        $this->login(3);
        $this->getJson($url)->assertNotFound();
        $this->postJson($url.'/1/consume', ['version' => 2, 'quantity' => 1])->assertNotFound();
        $this->deleteJson($url.'/1', ['version' => 2])->assertNotFound();
        $this->login(1);
        $this->postJson('/api/v1/households/3/kitchen/pantry', $this->lot())->assertForbidden();
        $this->deleteJson($url.'/1', ['version' => 1])->assertConflict();
        $this->deleteJson($url.'/1', ['version' => 2])->assertNoContent();
        $this->assertDatabaseCount('events', 0);
        $this->assertStringNotContainsString('Trứng', DB::table('audit_logs')->get()->toJson());
    }

    public function test_shopping_subtracts_nonexpired_matching_units_without_mutating_stock(): void
    {
        $base = '/api/v1/households/1/kitchen';
        $this->postJson($base.'/presets')->assertNoContent();
        $this->putJson($base.'/meals', ['recipe_id' => 1, 'day' => '2026-12-15', 'slot' => 'dinner'])->assertNoContent();
        foreach ([
            ['quantity' => 1], ['quantity' => 1, 'expires_on' => null],
            ['quantity' => 100, 'expires_on' => '2026-12-14'],
            ['quantity' => 100, 'unit' => 'g'],
        ] as $lot) {
            $this->postJson(self::URL, $this->lot($lot))->assertNoContent();
        }
        $this->postJson($base.'/shopping/generate', ['week' => '2026-12-15', 'use_pantry' => true])->assertNoContent();
        $items = $this->getJson($base.'?week=2026-12-15')->json('shopping');
        $this->assertSame(1, collect($items)->firstWhere('name', 'Trứng')['quantity']);
        $this->assertSame(202, (int) DB::table('pantry_items')->sum('quantity'));
        $this->postJson($base.'/shopping/generate', ['week' => '2026-12-15', 'use_pantry' => false])->assertNoContent();
        $items = $this->getJson($base.'?week=2026-12-15')->json('shopping');
        $this->assertSame(3, collect($items)->firstWhere('name', 'Trứng')['quantity']);
    }
}
