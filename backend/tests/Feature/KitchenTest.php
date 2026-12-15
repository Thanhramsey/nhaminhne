<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KitchenTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/households/1/kitchen';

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

    public function test_recipes_week_and_shopping_generation(): void
    {
        $url = self::URL;
        $range = '?week=2026-12-15';
        $this->postJson($url.'/presets')->assertNoContent();
        $this->postJson($url.'/presets')->assertNoContent();
        $this->getJson($url.$range)->assertJsonCount(6, 'recipes')->assertJsonPath('week', '2026-12-14');
        foreach (['lunch', 'dinner'] as $slot) {
            $this->putJson($url.'/meals', ['day' => '2026-12-15', 'slot' => $slot, 'recipe_id' => 1])->assertNoContent();
        }
        $this->putJson($url.'/meals', ['day' => '2026-12-15', 'slot' => 'lunch', 'recipe_id' => 2, 'version' => 2])->assertConflict();
        $this->postJson($url.'/shopping/generate', ['week' => '2026-12-15'])->assertNoContent();
        $items = $this->getJson($url.$range)->assertJsonCount(2, 'shopping')->json('shopping');
        $eggs = collect($items)->firstWhere('name', 'Trứng');
        $this->assertSame(6, $eggs['quantity']);
        $this->putJson($url.'/shopping/'.$eggs['id'], ['version' => 1, 'checked' => true])->assertNoContent();
        $this->putJson($url.'/shopping/'.$eggs['id'], ['version' => 1, 'checked' => false])->assertConflict();
        $this->postJson($url.'/shopping', ['week' => '2026-12-15', 'name' => 'Muối', 'quantity' => 1, 'unit' => 'phần'])->assertNoContent();
        $this->postJson($url.'/shopping/generate', ['week' => '2026-12-15'])->assertNoContent();
        $items = $this->getJson($url.$range)->assertJsonCount(3, 'shopping')->json('shopping');
        $this->assertEquals(1, collect($items)->firstWhere('name', 'Trứng')['checked']);
        $this->deleteJson($url.'/recipes/1', ['version' => 1])->assertConflict();
        $this->getJson($url.'?week=2026-12-21')->assertJsonCount(0, 'meals')->assertJsonCount(0, 'shopping');
    }

    public function test_tenant_and_viewer_boundaries(): void
    {
        $url = self::URL;
        $this->postJson($url.'/presets')->assertNoContent();
        $this->login(2);
        $this->postJson('/api/v1/households/2/kitchen/presets')->assertNoContent();
        $this->putJson($url.'/meals', ['day' => '2026-12-15', 'slot' => 'lunch', 'recipe_id' => 7])->assertNotFound();
        $this->deleteJson($url.'/recipes/1', ['version' => 1])->assertForbidden();
        $this->postJson($url.'/shopping', ['week' => '2026-12-15', 'name' => 'Demo', 'quantity' => 1, 'unit' => 'g'])->assertNoContent();
        $this->login(3);
        $this->getJson($url.'?week=2026-12-15')->assertNotFound();
        $this->deleteJson($url.'/shopping/1', ['version' => 1])->assertNotFound();
        $url = '/api/v1/households/2/kitchen';
        $this->getJson($url.'?week=2026-12-15')->assertOk();
        $this->postJson($url.'/presets')->assertForbidden();
        $this->putJson($url.'/shopping/1', ['checked' => true, 'version' => 1])->assertForbidden();
    }

    public function test_recipe_validation_and_revision(): void
    {
        $url = self::URL;
        $body = ['name' => 'Demo', 'minutes' => 20, 'servings' => 2, 'ingredients' => [['name' => 'Trứng', 'quantity' => 2, 'unit' => 'quả']], 'method' => 'Demo'];
        $this->postJson($url.'/recipes', $body)->assertNoContent();
        $this->postJson($url.'/recipes', ['ingredients' => [['name' => 'Demo', 'quantity' => -1, 'unit' => 'g']]] + $body)->assertUnprocessable();
        $this->putJson($url.'/recipes/1', ['version' => 1, 'name' => 'Demo 2'] + $body)->assertNoContent();
        $this->putJson($url.'/recipes/1', ['version' => 1] + $body)->assertConflict();
        $this->deleteJson($url.'/recipes/1', ['version' => 2])->assertNoContent();
        $this->assertDatabaseCount('recipes', 0);
        $this->assertStringNotContainsString('Trứng',DB::table('audit_logs')->get()->toJson());
    }
}
