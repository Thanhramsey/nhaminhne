<?php

namespace Tests\Feature;

use App\Finance\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class InstallmentsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/installments/household/1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->login(1);
        DB::transaction(fn () => Book::resolve('household', 1, true)->toggle(true));
    }

    private function login(int $id): void
    {
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail($id), 'web');
    }

    private function contract(array $extra = []): array
    {
        return $extra + ['name' => 'Món demo', 'provider' => 'Đơn vị demo', 'principal' => '1000000', 'total' => '1000000', 'terms' => 3, 'first_due_on' => '2026-01-31', 'monthly_amount' => null, 'note' => 'Dữ liệu giả'];
    }

    private function pay(array $extra = []): array
    {
        return $extra + ['version' => 1, 'paid' => true, 'paid_on' => '2026-02-10', 'note' => 'Ghi thử', 'request_id' => (string) Str::uuid()];
    }

    public function test_integer_schedule_anchor_month_budget_and_actual_cash(): void
    {
        $u = self::URL;
        $this->postJson($u, $this->contract())->assertNoContent();
        $this->getJson($u.'/1')->assertJsonPath('periods.0.amount', '333333')->assertJsonPath('periods.1.due_on', '2026-02-28')->assertJsonPath('periods.2.due_on', '2026-03-31')->assertJsonPath('periods.2.amount', '333334');
        $this->patchJson($u.'/1/periods/1', $this->pay())->assertNoContent();
        $this->getJson($u.'?month=2026-01')->assertJsonPath('summary.covered', '333333')->assertJsonPath('summary.actual', '0')->assertJsonPath('items.0.paid_count', 1)->assertJsonPath('items.0.remaining', '666667');
        $this->getJson($u.'?month=2026-02')->assertJsonPath('summary.due', '333333')->assertJsonPath('summary.remaining', '333333')->assertJsonPath('summary.actual', '333333');
        $this->getJson($u.'?month=2026-04')->assertJsonPath('summary.due', '0')->assertJsonPath('items.0.month_period', null);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_tick_undo_duplicate_version_and_immutable_history(): void
    {
        $u = self::URL;
        $this->postJson($u, $this->contract())->assertNoContent();
        $pay = $this->pay();
        $this->patchJson($u.'/1/periods/1', $pay)->assertNoContent();
        $this->patchJson($u.'/1/periods/2', $pay)->assertConflict();
        $this->patchJson($u.'/1/periods/2', ['version' => 2] + $pay)->assertConflict();
        $this->patchJson($u.'/1/periods/1', ['version' => 2, 'paid' => false])->assertNoContent();
        $this->getJson($u.'/1')->assertJsonPath('contract.remaining', '1000000')->assertJsonPath('contract.version', 3)->assertJsonCount(1, 'history');
        $this->putJson($u.'/1', ['version' => 3, 'total' => '1000001'] + $this->contract())->assertUnprocessable();
        $this->deleteJson($u.'/1', ['version' => 3])->assertConflict();
        $this->patchJson($u.'/1/periods/1', $this->pay(['version' => 3]))->assertNoContent();
        $this->patchJson($u.'/1/periods/2', $this->pay(['version' => 4]))->assertNoContent();
        $this->patchJson($u.'/1/periods/3', $this->pay(['version' => 5]))->assertNoContent();
        $this->getJson($u.'?month=2026-03')->assertJsonPath('items.0.state', 'completed')->assertJsonPath('items.0.remaining', '0');
        $this->assertStringNotContainsString('Ghi thử', DB::table('finance_audits')->get()->toJson());
    }

    public function test_imported_paid_period_without_actual_date_is_not_a_monthly_cash_entry(): void
    {
        $u = self::URL;
        $this->postJson($u, $this->contract())->assertNoContent();
        $this->patchJson($u.'/1/periods/1', $this->pay())->assertNoContent();
        DB::table('installment_payments')->where('id', 1)->update(['paid_on' => null]);
        $this->getJson($u.'?month=2026-01')->assertJsonPath('items.0.paid_count', 1)->assertJsonPath('summary.covered', '333333')->assertJsonPath('summary.actual', '0')->assertJsonPath('summary.undated', '333333');
        $this->getJson($u.'/1')->assertJsonPath('periods.0.paid_on', null)->assertJsonPath('history.0.paid_on', null);
        $this->patchJson($u.'/1/periods/2', $this->pay(['version' => 2, 'paid_on' => null]))->assertUnprocessable();
    }

    public function test_personal_household_creator_viewer_and_cross_tenant(): void
    {
        $u = self::URL;
        $this->postJson($u, $this->contract())->assertNoContent();
        $this->login(2);
        $this->getJson($u)->assertJsonCount(1, 'items');
        $this->getJson($u.'/1/export')->assertForbidden();
        $this->putJson($u.'/1/state', ['version' => 1, 'closed' => true])->assertForbidden();
        $this->deleteJson($u.'/1/purge', ['version' => 1])->assertForbidden();
        $this->patchJson($u.'/1/periods/1', $this->pay())->assertForbidden();
        $this->putJson($u.'/1', ['version' => 1] + $this->contract())->assertForbidden();
        $this->postJson($u, $this->contract())->assertNoContent();
        $this->patchJson($u.'/2/periods/4', $this->pay())->assertNoContent();
        $this->patchJson($u.'/2/periods/1', $this->pay(['version' => 2]))->assertNotFound();
        $this->getJson('/api/v1/installments/personal/1')->assertNotFound();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->update(['role' => 'viewer']);
        $this->getJson($u)->assertJsonCount(2, 'items');
        $this->patchJson($u.'/2/periods/5', $this->pay(['version' => 2]))->assertForbidden();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->delete();
        $this->getJson($u)->assertNotFound();
        $this->login(3);
        $this->getJson($u.'/1')->assertNotFound();
        $this->getJson($u.'/1/export')->assertNotFound();
        $this->deleteJson($u.'/1', ['version' => 1])->assertNotFound();
        $this->getJson('/api/v1/installments/family_group/1')->assertNotFound();
    }

    public function test_validation_fixed_monthly_disabled_and_financial_lifecycle(): void
    {
        $u = self::URL;
        $this->postJson($u, $this->contract(['monthly_amount' => 600000]))->assertUnprocessable();
        $this->postJson($u, $this->contract(['first_due_on' => '2099-12-31']))->assertUnprocessable();
        $this->postJson($u, $this->contract(['total' => '1.5']))->assertUnprocessable();
        $this->postJson($u, $this->contract(['monthly_amount' => 300000]))->assertNoContent();
        $this->getJson($u.'/1')->assertJsonPath('periods.2.amount', '400000');
        $this->putJson($u.'/1/state', ['version' => 1, 'closed' => true])->assertUnprocessable();
        foreach ([1, 2, 3] as $i) {
            $this->patchJson($u.'/1/periods/'.$i, $this->pay(['version' => $i]))->assertNoContent();
        }
        $this->getJson($u.'/1/export')->assertJsonPath('type', 'installment')->assertJsonCount(3, 'periods')->assertJsonCount(3, 'entries');
        $this->putJson($u.'/1/state', ['version' => 4, 'closed' => true])->assertNoContent();
        $this->patchJson($u.'/1/periods/1', ['version' => 5, 'paid' => false])->assertConflict();
        $pw = Str::random(24);
        User::findOrFail(1)->update(['password' => $pw]);
        $this->login(1);
        $this->deleteJson($u.'/1/purge', ['version' => 5, 'confirmation' => 'Món demo', 'password' => $pw])->assertNoContent();
        $this->assertDatabaseCount('installment_periods', 0);
        $this->assertDatabaseCount('installment_payments', 0);
        DB::transaction(fn () => Book::resolve('household', 1)->toggle(false));
        $this->getJson($u)->assertExactJson(['enabled' => false]);
        $this->postJson($u, $this->contract())->assertConflict();
    }
}
