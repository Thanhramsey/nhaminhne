<?php

namespace Tests\Feature;

use App\Activities\Split;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ActivitiesTest extends TestCase
{
    use RefreshDatabase;

    private const ROOT = '/api/v1/families/1/';

    private const GROUP = self::ROOT.'expense-groups';

    private const PLAN = self::ROOT.'plans';

    private function login(int $id): void
    {
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail($id), 'web');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->login(1);
    }

    private function create(array $ids = [1, 2], ?int $plan = null, bool $homes = false): string
    {
        $members = array_map(fn ($id) => ['user_id' => $id, 'household_id' => $homes ? $id : null], $ids);
        $id = $this->postJson(self::GROUP, ['title' => 'Demo', 'members' => $members, 'plan_id' => $plan])->assertCreated()->json('id');

        return self::GROUP.'/'.$id;
    }

    private function draft(int $payer = 1, int $amount = 101, array $ids = [1, 2]): array
    {
        return ['title' => 'M5 test', 'amount' => $amount, 'payer_id' => $payer, 'request_id' => (string) Str::uuid(), 'method' => 'equal', 'shares' => array_map(fn ($id) => ['user_id' => $id, 'units' => 1], $ids)];
    }

    public function test_allocations_and_deterministic_rounding(): void
    {
        $this->assertSame([1 => 34, 2 => 34, 3 => 33], Split::amounts(101, 'equal', [3 => 1, 2 => 1, 1 => 1]));
        $this->assertSame([1 => 25, 2 => 76], Split::amounts(101, 'percent', [1 => 2500, 2 => 7500]));
        $this->assertSame([1 => 2, 2 => 5], Split::amounts(7, 'weight', [1 => 1, 2 => 2]));
        $this->assertSame([1 => 1, 2 => 8], Split::amounts(9, 'fixed', [1 => 1, 2 => 8]));
        foreach ([1, 2, 13, 999999999999] as $amount) {
            $this->assertSame($amount, array_sum(Split::amounts($amount, 'weight', [1 => 1000000, 2 => 991, 3 => 25])));
        }
        $url = $this->create();
        foreach (['fixed', 'percent'] as $method) {
            $this->postJson($url.'/expenses', ['method' => $method] + $this->draft())->assertUnprocessable();
        }
        $this->postJson($url.'/expenses', $this->draft(1, 4, [1, 1]))->assertUnprocessable();
        $this->postJson($url.'/expenses', $this->draft(1, 4, [1, 3]))->assertNotFound();
        $this->postJson($url.'/expenses', $this->draft(3))->assertNotFound();
        $this->assertDatabaseCount('shared_expenses', 0);
        $draft = $this->draft();
        $this->postJson($url.'/expenses', $draft)->assertNoContent();
        $this->postJson($url.'/expenses', $draft)->assertConflict();
        $this->getJson($url)->assertJsonPath('expenses.0.shares.0.amount', 51);
        $this->deleteJson($url.'/expenses/1')->assertNoContent();
        $this->getJson($url)->assertJsonPath('total', 0)->assertJsonCount(0, 'suggestions');
    }

    public function test_three_households_two_party_confirmation(): void
    {
        $this->patchJson('/api/v1/spaces/family_group/1/members/3', ['role' => 'member'])->assertNoContent();
        foreach ([1, 2, 3] as $id) {
            $this->login($id);
            $this->putJson(self::ROOT.'delegate', ['household_id' => $id])->assertNoContent();
        }
        $this->login(1);
        $url = $this->create([1, 2, 3], null, true);
        foreach ([1 => 3000000, 2 => 2100000, 3 => 1200000] as $payer => $amount) {
            $this->postJson($url.'/expenses', $this->draft($payer, $amount, [1, 2, 3]))->assertNoContent();
        }
        $this->getJson($url)->assertJsonPath('total', 6300000)->assertJsonPath('members.1.balance', 0)->assertJsonPath('suggestions', [['sender_id' => 3, 'recipient_id' => 1, 'amount' => 900000]]);
        $pay = ['recipient_id' => 1, 'amount' => 900000, 'request_id' => (string) Str::uuid()];
        $this->login(3);
        $this->postJson($url.'/settlements', ['amount' => 899999] + $pay)->assertConflict();
        $this->postJson($url.'/settlements', $pay)->assertNoContent();
        $this->postJson($url.'/settlements', $pay)->assertConflict();
        $this->postJson($url.'/settlements', ['request_id' => (string) Str::uuid()] + $pay)->assertConflict();
        $this->getJson($url)->assertJsonPath('members.2.balance', -900000)->assertJsonCount(0, 'suggestions');
        $this->putJson($url.'/settlements/1', ['status' => 'received'])->assertForbidden();
        $this->login(2);
        $this->putJson($url.'/settlements/1', ['status' => 'received'])->assertForbidden();
        $this->login(1);
        $this->putJson($url.'/settlements/1', ['status' => 'received'])->assertNoContent();
        $this->putJson($url.'/settlements/1', ['status' => 'received'])->assertConflict();
        $this->getJson($url)->assertJsonCount(0, 'suggestions')->assertJsonPath('members.0.balance', 0)->assertJsonPath('members.2.balance', 0);
        $this->assertDatabaseCount('finance_books', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_privacy_delegation_and_revocation(): void
    {
        $this->postJson(self::GROUP, ['title' => 'Demo', 'members' => [['user_id' => 1], ['user_id' => 2, 'household_id' => 2]]])->assertNotFound();
        $this->putJson(self::ROOT.'delegate', ['household_id' => 2])->assertNotFound();
        $url = $this->create();
        $this->login(3);
        $this->getJson($url)->assertNotFound();
        $this->getJson(self::ROOT.'activities')->assertJsonCount(0, 'groups');
        $this->postJson($url.'/expenses', $this->draft())->assertForbidden();
        $this->postJson(self::PLAN, ['title' => 'Demo'])->assertForbidden();
        $this->login(1);
        $this->postJson('/api/v1/spaces/family_group', ['name' => 'Demo2'])->assertCreated();
        $this->getJson('/api/v1/families/2/expense-groups/1')->assertNotFound();
        $this->deleteJson('/api/v1/spaces/family_group/1/members/2')->assertNoContent();
        $this->postJson($url.'/expenses', $this->draft())->assertNotFound();
        $this->login(2);
        $this->getJson($url)->assertNotFound();
        $this->getJson(self::ROOT.'activities')->assertNotFound();
    }

    public function test_group_is_private_even_from_family_owner_and_pending_can_be_rejected(): void
    {
        $this->patchJson('/api/v1/spaces/family_group/1/members/3', ['role' => 'member'])->assertNoContent();
        $this->login(2);
        $url = $this->create([2, 3]);
        $this->postJson($url.'/expenses', $this->draft(2, 100, [2, 3]))->assertNoContent();
        $this->login(1);
        $this->getJson($url)->assertNotFound();
        $this->getJson(self::ROOT.'activities')->assertJsonCount(0, 'groups');
        $this->deleteJson($url.'/expenses/1')->assertNotFound();
        $this->login(3);
        $this->deleteJson($url.'/expenses/1')->assertForbidden();
        $pay = ['recipient_id' => 2, 'amount' => 50];
        $this->postJson($url.'/settlements', $pay + ['request_id' => (string) Str::uuid()])->assertNoContent();
        $this->putJson($url.'/settlements/1', ['status' => 'cancelled'])->assertNoContent();
        $this->postJson($url.'/settlements', $pay + ['request_id' => (string) Str::uuid()])->assertNoContent();
        $this->login(2);
        $this->putJson($url.'/settlements/2', ['status' => 'rejected'])->assertNoContent();
        $this->getJson($url)->assertJsonPath('suggestions.0.amount', 50)->assertJsonCount(2, 'settlements');
    }

    public function test_three_split_inputs_persist_the_exact_total(): void
    {
        $url = $this->create();
        foreach (['percent' => [3333, 6667], 'weight' => [1, 2], 'fixed' => [33, 68]] as $method => $parts) {
            $data = $this->draft();
            $data['method'] = $method;
            foreach ($parts as $i => $value) {
                $data['shares'][$i]['units'] = $value;
            }
            $this->postJson($url.'/expenses', $data)->assertNoContent();
            $item = $this->getJson($url)->assertOk()->json('expenses.0');
            $this->assertSame(101, array_sum(array_column($item['shares'], 'amount')));
        }
        $this->assertStringNotContainsString('M5 test', DB::table('audit_logs')->get()->toJson());
    }

    public function test_plans_poll_attendance_tasks_and_link(): void
    {
        $url = self::PLAN.'/1';
        foreach ([1, 2] as $id) {
            $this->postJson(self::PLAN, ['title' => 'Demo'])->assertCreated();
            $this->postJson(self::PLAN.'/'.$id.'/options', ['place' => 'A', 'day' => '2026-12-24', 'hour' => '09:30'])->assertNoContent();
        }
        $this->postJson($url.'/tasks', ['title' => 'Demo'])->assertNoContent();
        $this->create([1, 2], 1);
        $this->login(2);
        $this->getJson(self::ROOT.'activities')->assertJsonPath('groups.0.plan_id', 1);
        $this->putJson($url.'/vote', ['option_id' => 2])->assertNotFound();
        $this->postJson($url.'/options', ['place' => 'B', 'day' => '2026-12-25', 'hour' => '10:00'])->assertNoContent();
        foreach ([1, 3, 3] as $option) {
            $this->putJson($url.'/vote', ['option_id' => $option])->assertNoContent();
        }
        $this->putJson($url.'/choose', ['option_id' => 1])->assertForbidden();
        $this->putJson($url.'/attendance', ['status' => 'yes'])->assertNoContent();
        $this->putJson(self::PLAN.'/2/tasks/1', ['done' => true])->assertNotFound();
        $this->putJson($url.'/tasks/1', ['done' => true])->assertNoContent();
        $this->getJson($url)->assertJsonPath('options.0.votes', 0)->assertJsonPath('options.1.votes', 1)->assertJsonPath('vote', 3)->assertJsonPath('participants.0.user_id', 2)->assertJsonPath('tasks.0.done', 1);
        $this->login(1);
        $this->putJson($url.'/choose', ['option_id' => 3])->assertNoContent();
        $this->putJson($url.'/vote', ['option_id' => 1])->assertConflict();
        $this->login(3);
        $this->getJson($url)->assertJsonPath('plan.chosen_option_id', 3);
        $this->putJson($url.'/vote', ['option_id' => 1])->assertForbidden();
    }
}
