<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PricesTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/households/1/kitchen/prices';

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

    private function draft(): array
    {
        return ['request_id' => (string) Str::uuid(), 'image_hash' => str_repeat('a', 64), 'shop' => 'Demo', 'purchased_on' => '2026-01-01', 'rows' => [['name' => 'Trứng', 'quantity' => 2, 'unit' => 'quả', 'total' => '30000', 'add_to_pantry' => true, 'expires_on' => null, 'location' => 'fridge']]];
    }

    public function test_confirmed_import_is_atomic_and_idempotent(): void
    {
        $body = $this->draft();
        $this->postJson(self::URL, $body)->assertCreated()->assertJsonPath('lots', 1);
        $this->postJson(self::URL, $body)->assertConflict();
        $this->postJson(self::URL, ['request_id' => (string) Str::uuid()] + $body)->assertConflict();
        $this->assertDatabaseCount('pantry_items', 1);
        $this->assertDatabaseCount('purchase_prices', 1);
        $this->assertDatabaseCount('events', 0);
        $body = $this->draft();
        $body['image_hash'] = str_repeat('b', 64);
        $body['rows'][] = ['name' => 'Bad', 'quantity' => -1, 'unit' => 'g', 'total' => '10000', 'add_to_pantry' => true, 'expires_on' => null, 'location' => 'fridge'];
        $this->postJson(self::URL, $body)->assertUnprocessable();
        $this->assertDatabaseCount('purchase_prices', 1);
        $this->assertDatabaseCount('pantry_items', 1);
        $this->deleteJson(self::URL.'/1')->assertNoContent();
        $this->getJson(self::URL)->assertJsonCount(0, 'items');
        $this->assertDatabaseCount('pantry_items', 1);
        $this->assertStringNotContainsString('Trứng', DB::table('audit_logs')->get()->toJson());
    }

    public function test_prior_price_and_tenant_permissions(): void
    {
        $body = $this->draft();
        $body['image_hash'] = null;
        $this->postJson(self::URL, $body)->assertCreated();
        $body['request_id'] = (string) Str::uuid();
        $body['purchased_on'] = '2026-01-02';
        $body['rows'][0]['total'] = '40000';
        $body['rows'][0]['add_to_pantry'] = false;
        $this->postJson(self::URL, $body)->assertCreated();
        $this->getJson(self::URL)->assertJsonPath('items.0.previous.total', 30000);
        $this->login(2);
        $this->deleteJson(self::URL.'/1')->assertForbidden();
        $this->getJson('/api/v1/households/3/kitchen/prices')->assertNotFound();
        $this->login(3);
        $this->getJson(self::URL)->assertNotFound();
        $this->postJson(self::URL, $this->draft())->assertNotFound();
        $this->postJson('/api/v1/households/2/kitchen/prices',$this->draft())->assertForbidden();
    }
}
