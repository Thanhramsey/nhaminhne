<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ItemsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/households/1/items';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->login(1);
        $this->travelTo(Carbon::parse('2026-12-15 03:00:00', 'UTC'));
    }

    private function login(int $id): void
    {
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail($id), 'web');
    }

    private function item(): array
    {
        return ['name' => 'Máy khoan demo', 'room' => 'Kho', 'cabinet' => 'Kệ A', 'compartment' => 'Hộp 2', 'note' => 'Demo'];
    }

    public function test_location_search_and_loan_lifecycle(): void
    {
        $url = self::URL;
        $this->postJson($url, $this->item())->assertNoContent();
        $this->getJson($url.'?q=Kệ')->assertJsonCount(1, 'items')->assertJsonPath('rooms.0', 'Kho');
        $loan = ['version' => 1, 'borrower' => 'Bạn demo', 'lent_on' => '2026-12-01', 'due_on' => '2026-12-10'];
        $this->postJson($url.'/1/lend', $loan)->assertNoContent();
        $this->postJson($url.'/1/lend', $loan)->assertConflict();
        $this->postJson($url.'/1/lend', ['version' => 2] + $loan)->assertConflict();
        $this->getJson($url.'?status=overdue')->assertJsonPath('items.0.loan.borrower', 'Bạn demo');
        $this->getJson($url.'?status=home')->assertJsonCount(0, 'items');
        $this->deleteJson($url.'/1', ['version' => 2])->assertConflict();
        $this->postJson($url.'/1/return', ['version' => 2, 'returned_on' => '2026-11-30'])->assertUnprocessable();
        $this->postJson($url.'/1/return', ['version' => 2, 'returned_on' => '2026-12-15'])->assertNoContent();
        $this->getJson($url.'?status=home')->assertJsonPath('items.0.loan', null)->assertJsonPath('items.0.loans.0.returned_on', '2026-12-15');
        $this->putJson($url.'/1', ['version' => 3, 'room' => 'Phòng khách'] + $this->item())->assertNoContent();
        $this->deleteJson($url.'/1', ['version' => 4])->assertNoContent();
        $this->assertDatabaseCount('item_loans', 0);
    }

    public function test_cross_tenant_viewer_author_and_stale_updates(): void
    {
        $url = self::URL;
        $this->postJson($url, $this->item())->assertNoContent();
        $this->login(2);
        $this->getJson($url)->assertOk();
        $this->putJson($url.'/1', ['version' => 1] + $this->item())->assertForbidden();
        $this->deleteJson($url.'/1', ['version' => 1])->assertForbidden();
        $this->postJson($url.'/1/lend', ['version' => 1])->assertForbidden();
        $this->login(3);
        $this->getJson($url)->assertNotFound();
        $this->deleteJson('/api/v1/households/3/items/1', ['version' => 1])->assertNotFound();
        $this->deleteJson($url.'/1', ['version' => 1])->assertNotFound();
        $this->login(1);
        $this->postJson('/api/v1/households/3/items', $this->item())->assertForbidden();
        $this->putJson($url.'/1', ['version' => 1] + $this->item())->assertNoContent();
        $this->putJson($url.'/1', ['version' => 1] + $this->item())->assertConflict();
        $this->assertStringNotContainsString('Máy khoan', DB::table('audit_logs')->get()->toJson());
    }
}
