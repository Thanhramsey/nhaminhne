<?php

namespace Tests\Feature;

use App\Finance\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SavingsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/savings/household/1';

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

    private function enable(string $scope = 'household', int $id = 1): void
    {
        DB::transaction(fn () => Book::resolve($scope, $id, true)->toggle(true));
    }

    private function goal(): array
    {
        return ['name' => 'Mục tiêu demo', 'target' => '1000000', 'target_on' => null, 'note' => 'Ghi chú giả'];
    }

    private function entry(array $extra = []): array
    {
        return $extra + ['kind' => 'deposit', 'amount' => '400000', 'occurred_on' => now('Asia/Ho_Chi_Minh')->toDateString(), 'request_id' => (string) Str::uuid(), 'note' => 'Khoản demo', 'version' => 1];
    }

    public function test_integer_balance_duplicate_version_and_history_retention(): void
    {
        $this->enable();
        $url = self::URL;
        $this->postJson($url, $this->goal())->assertNoContent();
        $entry = $this->entry();
        $this->postJson($url.'/1/entries', $entry)->assertNoContent();
        $this->postJson($url.'/1/entries', ['version' => 2] + $entry)->assertConflict();
        $this->postJson($url.'/1/entries', $this->entry())->assertConflict();
        $this->postJson($url.'/1/entries', $this->entry(['version' => 2, 'kind' => 'withdraw', 'amount' => '400001']))->assertUnprocessable();
        $this->postJson($url.'/1/entries', $this->entry(['version' => 2, 'kind' => 'withdraw', 'amount' => '100000']))->assertNoContent();
        $this->getJson($url)->assertJsonPath('items.0.balance', '300000')->assertJsonPath('items.0.target', '1000000')->assertJsonPath('items.0.version', 3);
        $this->getJson($url.'/1/entries')->assertJsonCount(2, 'items')->assertJsonPath('items.0.amount', '100000');
        $this->deleteJson($url.'/1', ['version' => 3])->assertConflict();
        $this->putJson($url.'/1', ['version' => 3] + $this->goal())->assertNoContent();
        $this->assertDatabaseCount('transactions', 0);
        $this->assertStringNotContainsString('Khoản demo', DB::table('finance_audits')->get()->toJson());
        $this->postJson($url, $this->goal())->assertNoContent();
        $this->deleteJson($url.'/2', ['version' => 1])->assertNoContent();
    }

    public function test_disabled_personal_household_viewer_and_cross_scope(): void
    {
        $url = self::URL;
        $this->getJson($url)->assertExactJson(['enabled' => false]);
        $this->postJson($url, $this->goal())->assertConflict();
        $this->enable();
        $this->postJson($url, $this->goal())->assertNoContent();
        $this->enable('personal', 1);
        $this->postJson('/api/v1/savings/personal/1', $this->goal())->assertNoContent();
        $this->login(2);
        $this->getJson('/api/v1/savings/personal/1')->assertNotFound();
        $this->postJson('/api/v1/savings/personal/1/2/entries', $this->entry())->assertNotFound();
        $this->postJson($url.'/2/entries', $this->entry())->assertNotFound();
        $this->getJson($url.'/2/entries')->assertNotFound();
        $this->putJson($url.'/1', ['version' => 1] + $this->goal())->assertForbidden();
        $this->postJson($url.'/1/entries', $this->entry(['kind' => 'withdraw', 'amount' => '1']))->assertForbidden();
        $this->postJson($url.'/1/entries', $this->entry())->assertNoContent();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->update(['role' => 'viewer']);
        $this->getJson($url)->assertJsonPath('items.0.balance', '400000');
        $this->postJson($url.'/1/entries', $this->entry(['version' => 2]))->assertForbidden();
        $this->postJson($url, $this->goal())->assertForbidden();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->delete();
        $this->getJson($url)->assertNotFound();
        $this->login(3);
        $this->getJson($url)->assertNotFound();
        $this->getJson($url.'/1/entries')->assertNotFound();
        $this->deleteJson($url.'/1', ['version' => 2])->assertNotFound();
        $this->login(1);
        DB::transaction(fn () => Book::resolve('household', 1)->toggle(false));
        $this->getJson($url.'/1/entries')->assertExactJson(['enabled' => false]);
        $this->postJson($url.'/1/entries', $this->entry(['version' => 2]))->assertConflict();
        $this->getJson('/api/v1/savings/family_group/1')->assertNotFound();
    }

    public function test_invalid_money_date_and_max_balance_rollback(): void
    {
        $this->enable();
        $url = self::URL;
        $this->postJson($url, $this->goal())->assertNoContent();
        foreach (['0', '-1', '1.5', '1000000000000'] as $amount) {
            $this->postJson($url.'/1/entries', $this->entry(['amount' => $amount]))->assertUnprocessable();
        }
        $this->postJson($url.'/1/entries', $this->entry(['occurred_on' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString()]))->assertUnprocessable();
        $this->postJson($url.'/1/entries', $this->entry(['amount' => '999999999999']))->assertNoContent();
        $this->postJson($url.'/1/entries', $this->entry(['amount' => '1', 'version' => 2]))->assertUnprocessable();
        $this->getJson($url)->assertJsonPath('items.0.balance', '999999999999')->assertJsonPath('items.0.version', 2);
        $this->assertDatabaseCount('savings_entries', 1);
    }
}
