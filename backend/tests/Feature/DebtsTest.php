<?php

namespace Tests\Feature;

use App\Finance\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DebtsTest extends TestCase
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

    private function enable(): void
    {
        DB::transaction(fn () => Book::resolve('personal', auth()->id(), true)->toggle(true));
    }

    private function debt(): array
    {
        return ['counterparty' => 'Bạn demo', 'direction' => 'lend', 'principal' => '1000000', 'started_on' => '2026-01-01', 'due_on' => null, 'note' => 'Nội dung giả'];
    }

    private function pay(array $extra = []): array
    {
        return $extra + ['amount' => '400000', 'paid_on' => '2026-01-02', 'request_id' => (string) Str::uuid(), 'version' => 1];
    }

    public function test_balance_duplicate_void_and_history(): void
    {
        $this->enable();
        $url = '/api/v1/debts';
        $this->postJson($url, $this->debt())->assertNoContent();
        $pay = $this->pay();
        $this->postJson($url.'/1/payments', $pay)->assertNoContent();
        $this->postJson($url.'/1/payments', ['version' => 2] + $pay)->assertConflict();
        $this->postJson($url.'/1/payments', $this->pay())->assertConflict();
        $this->postJson($url.'/1/payments', $this->pay(['amount' => '600001', 'version' => 2]))->assertUnprocessable();
        $this->getJson($url)->assertJsonPath('items.0.remaining', '600000')->assertJsonPath('items.0.paid', '400000');
        $this->putJson($url.'/1', ['version' => 2, 'principal' => '2000000'] + $this->debt())->assertUnprocessable();
        $this->deleteJson($url.'/1', ['version' => 2])->assertConflict();
        $this->deleteJson($url.'/1/payments/1', ['version' => 2])->assertNoContent();
        $this->getJson($url)->assertJsonPath('items.0.remaining', '1000000');
        $this->deleteJson($url.'/1/payments/1', ['version' => 3])->assertNotFound();
        $this->getJson($url.'/1/payments')->assertJsonCount(1, 'items')->assertJsonPath('version', 3);
        $this->postJson($url.'/1/payments', $this->pay(['amount' => '1000000', 'version' => 3]))->assertNoContent();
        $this->getJson($url)->assertJsonPath('items.0.remaining', '0');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertStringNotContainsString('Nội dung giả', DB::table('finance_audits')->get()->toJson());
    }

    public function test_personal_only_disabled_and_cross_user(): void
    {
        $url = '/api/v1/debts';
        $this->getJson($url)->assertExactJson(['enabled' => false]);
        $this->postJson($url, $this->debt())->assertConflict();
        $this->enable();
        $this->postJson($url, $this->debt())->assertNoContent();
        $this->login(2);
        $this->enable();
        $this->getJson($url)->assertJsonCount(0, 'items');
        $this->putJson($url.'/1', ['version' => 1] + $this->debt())->assertNotFound();
        $this->getJson($url.'/1/payments')->assertNotFound();
        $this->postJson($url.'/1/payments', $this->pay())->assertNotFound();
        $this->deleteJson($url.'/1', ['version' => 1])->assertNotFound();
        $this->deleteJson($url.'/1/payments/1', ['version' => 1])->assertNotFound();
        $this->login(1);
        DB::transaction(fn () => Book::resolve('personal', 1)->toggle(false));
        $this->getJson($url.'/1/payments')->assertExactJson(['enabled' => false]);
        $this->postJson($url.'/1/payments', $this->pay())->assertConflict();
    }

    public function test_dates_amount_and_empty_deletion(): void
    {
        $this->enable();
        $url = '/api/v1/debts';
        $this->postJson($url, ['due_on' => '2025-12-31'] + $this->debt())->assertUnprocessable();
        $this->postJson($url, $this->debt())->assertNoContent();
        foreach (['0', '-1', '1.5', '1000000000000'] as $amount) {
            $this->postJson($url.'/1/payments', $this->pay(['amount' => $amount]))->assertUnprocessable();
        }
        $this->postJson($url.'/1/payments', $this->pay(['paid_on' => '2025-12-31']))->assertUnprocessable();
        $this->postJson($url.'/1/payments', $this->pay(['paid_on' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString()]))->assertUnprocessable();
        $this->deleteJson($url.'/1',['version' => 1])->assertNoContent();
        $this->assertDatabaseCount('private_debts',0);
    }
}
