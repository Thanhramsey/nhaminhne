<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChildrenTest extends TestCase
{
    use RefreshDatabase;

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

    private function profile(): array
    {
        return ['name' => 'Bé demo', 'birth_on' => '2025-01-01', 'note' => 'Dữ liệu giả'];
    }

    private function record(array $extra = []): array
    {
        return $extra + ['version' => 1, 'kind' => 'growth', 'status' => 'done', 'recorded_on' => '2026-01-01', 'title' => 'Đo thử', 'height_cm' => '75.5', 'weight_kg' => '9.125'];
    }

    public function test_private_records_versions_and_delete(): void
    {
        $u = '/api/v1/children';
        $this->postJson($u, $this->profile())->assertNoContent();
        $this->postJson($u.'/1/records', $this->record())->assertNoContent();
        $this->getJson($u.'/1/records')->assertJsonCount(1, 'items')->assertJsonPath('child.version', 2);
        $this->postJson($u.'/1/records', $this->record())->assertConflict();
        $this->putJson($u.'/1/records/1', $this->record(['version' => 2, 'weight_kg' => '9.200']))->assertNoContent();
        $this->login(2);
        $this->getJson($u)->assertJsonCount(0, 'items');
        $this->getJson($u.'/1/records')->assertNotFound();
        $this->putJson($u.'/1', ['version' => 3] + $this->profile())->assertNotFound();
        $this->deleteJson($u.'/1', ['version' => 3, 'confirmation' => 'Bé demo'])->assertNotFound();
        $this->postJson($u.'/1/records', $this->record(['version' => 3]))->assertNotFound();
        $this->deleteJson($u.'/1/records/1', ['version' => 3])->assertNotFound();
        $this->login(1);
        $this->putJson($u.'/1', ['version' => 3, 'birth_on' => '2025-02-01'] + $this->profile())->assertUnprocessable();
        $this->deleteJson($u.'/1', ['version' => 3, 'confirmation' => 'Sai'])->assertUnprocessable();
        $this->deleteJson($u.'/1', ['version' => 3, 'confirmation' => 'Bé demo'])->assertNoContent();
        $this->assertDatabaseCount('child_records', 0);
        $this->assertStringNotContainsString('Bé demo', DB::table('child_audits')->get()->toJson());
    }

    public function test_parent_entered_schedule_and_invalid_measurements(): void
    {
        $u = '/api/v1/children';
        $this->postJson($u, $this->profile())->assertNoContent();
        foreach ([['height_cm' => '75.55'], ['weight_kg' => '-1'], ['recorded_on' => '2024-12-31'], ['status' => 'planned']] as $bad) {
            $this->postJson($u.'/1/records', $this->record($bad))->assertUnprocessable();
        }
        $this->postJson($u.'/1/records', $this->record(['recorded_on' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString()]))->assertUnprocessable();
        $this->postJson($u.'/1/records', $this->record(['kind' => 'vaccine', 'status' => 'planned', 'recorded_on' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString()]))->assertNoContent();
        $this->getJson($u.'/1/records')->assertJsonPath('items.0.height_cm', null);
        $this->deleteJson($u.'/1/records/1',['version' => 2])->assertNoContent();
    }
}
