<?php

namespace Tests\Feature;

use App\Finance\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinancialLifecycleTest extends TestCase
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

    public function test_savings_export_close_reopen_and_password_purge(): void
    {
        DB::transaction(fn () => Book::resolve('household', 1, true)->toggle(true));
        $u = '/api/v1/savings/household/1';
        $this->postJson($u, ['name' => 'Quỹ demo', 'target' => 1000000, 'target_on' => null])->assertNoContent();
        $this->postJson($u.'/1/entries', ['amount' => 100000, 'kind' => 'deposit', 'occurred_on' => now('Asia/Ho_Chi_Minh')->toDateString(), 'request_id' => (string) Str::uuid(), 'version' => 1])->assertNoContent();
        $this->getJson($u.'/1/export')->assertOk()->assertJsonPath('format', 'nhaminh-financial-v1')->assertJsonCount(1, 'entries')->assertHeader('Cache-Control', 'no-store, private');
        $this->login(2);
        $this->getJson($u.'/1/export')->assertForbidden();
        $this->putJson($u.'/1/state', ['version' => 2, 'closed' => true])->assertForbidden();
        $this->login(1);
        $this->putJson($u.'/1/state', ['version' => 2, 'closed' => true])->assertNoContent();
        $this->postJson($u.'/1/entries', ['version' => 3])->assertConflict();
        $this->putJson($u.'/1/state', ['version' => 3, 'closed' => false])->assertNoContent();
        $this->putJson($u.'/1/state', ['version' => 4, 'closed' => true])->assertNoContent();
        $this->deleteJson($u.'/1/purge', ['version' => 5, 'confirmation' => 'Quỹ demo', 'password' => 'wrong'])->assertUnprocessable();
        $password = Str::random(24);
        User::findOrFail(1)->update(['password' => $password]);
        $this->login(1);
        $this->deleteJson($u.'/1/purge', ['version' => 5, 'confirmation' => 'Quỹ demo', 'password' => $password])->assertNoContent();
        $this->assertDatabaseCount('savings_entries', 0);
        $this->assertDatabaseCount('savings_goals', 0);
    }

    public function test_debt_close_requires_repaid_export_idor_and_purge(): void
    {
        DB::transaction(fn () => Book::resolve('personal', 1, true)->toggle(true));
        $u = '/api/v1/debts';
        $this->postJson($u, ['counterparty' => 'Bạn demo', 'direction' => 'borrow', 'principal' => 1000, 'started_on' => '2026-01-01', 'due_on' => null])->assertNoContent();
        $this->putJson($u.'/1/state', ['version' => 1, 'closed' => true])->assertUnprocessable();
        $this->postJson($u.'/1/payments', ['version' => 1, 'amount' => 1000, 'paid_on' => '2026-01-02', 'request_id' => (string) Str::uuid()])->assertNoContent();
        $this->getJson($u.'/1/export')->assertJsonCount(1, 'entries');
        $this->putJson($u.'/1/state', ['version' => 2, 'closed' => true])->assertNoContent();
        $this->deleteJson($u.'/1/payments/1', ['version' => 3])->assertConflict();
        $this->login(2);
        DB::transaction(fn () => Book::resolve('personal', 2, true)->toggle(true));
        $this->getJson($u.'/1/export')->assertNotFound();
        $this->putJson($u.'/1/state', ['version' => 3, 'closed' => false])->assertNotFound();
        $this->deleteJson($u.'/1/purge',['version' => 3])->assertNotFound();
    }
}
