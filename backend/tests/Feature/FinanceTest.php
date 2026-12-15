<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    const HOME = '/api/v1/finance/household/1';

    const OWN = '/api/v1/finance/personal/1';

    const PERIOD = '?from=2026-01-01&to=2026-03-31';

    private function login(int $id): void
    {
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail($id), 'web');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->travelTo(now()->setDate(2026, 3, 31)->setTime(3, 0));
        $this->login(1);
        $this->getJson(self::HOME)->assertJsonPath('enabled', false);
        $this->putJson(self::HOME.'/settings', ['enabled' => true])->assertNoContent();
        foreach (['A', 'B'] as $name) {
            $this->postJson(self::HOME.'/wallets', ['name' => $name, 'opening' => 100, 'kind' => 'cash'])->assertNoContent();
        }
    }

    private function draft(array $fields = []): array
    {
        return $fields + ['request_id' => (string) Str::uuid(), 'wallet_id' => 1, 'category_id' => 1, 'amount' => 21, 'kind' => 'expense', 'occurred_on' => '2026-03-01'];
    }

    public function test_double_entry_reports_and_versions(): void
    {
        $url = self::HOME.'/transactions';
        $entry = $this->draft(['kind' => 'transfer', 'to_wallet_id' => 2, 'amount' => 45]);
        $this->postJson($url, $entry)->assertNoContent();
        $this->postJson($url, $entry)->assertConflict();
        $this->postJson($url, ['to_wallet_id' => 1] + $entry)->assertUnprocessable();
        $this->postJson($url, $this->draft())->assertNoContent();
        $this->postJson($url, $this->draft(['kind' => 'income', 'category_id' => 6, 'amount' => 70]))->assertNoContent();
        $this->putJson(self::HOME.'/budgets', ['month' => '2026-03-01', 'amount' => 200])->assertNoContent();
        $this->getJson(self::HOME.self::PERIOD)->assertOk()->assertJsonPath('count', 3)->assertJsonPath('wallets.0.balance', '104')->assertJsonPath('wallets.1.balance', '145')->assertJsonPath('expense', '21')->assertJsonPath('income', '70')->assertJsonPath('budget', 200)->assertJsonPath('spent', '21')->assertJsonPath('items.2.destination', 'B');
        $this->putJson($url.'/1', ['amount' => 11, 'version' => 1] + $entry)->assertNoContent();
        $this->deleteJson($url.'/1', ['version' => 1])->assertConflict();
        $this->assertDatabaseCount('transactions', 4);
        $this->deleteJson($url.'/1', ['version' => 2])->assertNoContent();
        $this->assertDatabaseCount('transactions', 2);
        $this->getJson(self::HOME.self::PERIOD)->assertJsonPath('wallets.0.balance', '149')->assertJsonPath('wallets.1.balance', '100');
        foreach ([0, -1, 1.23, '1e4', '1000000000000'] as $bad) {
            $this->postJson($url, $this->draft(['amount' => $bad]))->assertUnprocessable();
        }
    }

    public function test_scope_export_and_revocation(): void
    {
        $this->putJson(self::OWN.'/settings', ['enabled' => true])->assertNoContent();
        $this->postJson(self::OWN.'/wallets', ['name' => 'Personal', 'opening' => 100, 'kind' => 'account'])->assertNoContent();
        $this->postJson(self::OWN.'/transactions', $this->draft(['wallet_id' => 3, 'category_id' => 26, 'note' => 'PRIVATE']))->assertNoContent();
        $url = self::HOME.'/transactions';
        foreach ([['wallet_id' => 3], ['category_id' => 26], ['kind' => 'transfer', 'to_wallet_id' => 3]] as $bad) {
            $this->postJson($url, $this->draft($bad))->assertNotFound();
        }
        $this->deleteJson($url.'/1', ['version' => 1])->assertNotFound();
        $this->postJson($url, $this->draft(['note' => '=DEMO']))->assertNoContent();
        $this->getJson('/api/v1/finance/family_group/1'.self::PERIOD)->assertNotFound();
        $this->getJson(self::HOME.self::PERIOD)->assertJsonPath('count', 1);
        foreach (['csv', 'xlsx'] as $format) {
            $response = $this->get(self::HOME.'/export/'.$format.self::PERIOD)->assertOk()->assertDownload('thu-chi.'.$format);
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $path = $response->baseResponse->getFile()->getPathname();
            if ($format === 'csv') {
                $contents = file_get_contents($path);
                $this->assertStringContainsString("'=DEMO", $contents);
                $this->assertStringStartsWith("\xEF\xBB\xBF", $contents);
            } else {
                $zip = new \ZipArchive;
                $this->assertTrue($zip->open($path));
                $contents = $zip->getFromName('xl/worksheets/sheet1.xml');
                $zip->close();
                $this->assertStringContainsString('DEMO', $contents);
                $this->assertStringNotContainsString('<f>', $contents);
            }
            $this->assertStringNotContainsString('PRIVATE', $contents);
            unlink($path);
        }
        $this->login(2);
        foreach ([self::OWN, '/api/v1/finance/household/3'] as $other) {
            $this->getJson($other.self::PERIOD)->assertNotFound();
            $this->getJson($other.'/export/csv'.self::PERIOD)->assertNotFound();
            $this->putJson($other.'/settings', ['enabled' => true])->assertNotFound();
        }
        $this->postJson($url, $this->draft())->assertNoContent();
        $this->putJson($url.'/2', $this->draft(['version' => 1]))->assertForbidden();
        $this->getJson(self::HOME.'/export/xlsx'.self::PERIOD)->assertForbidden();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->update(['role' => 'viewer']);
        $this->getJson(self::HOME.self::PERIOD)->assertOk();
        $this->postJson($url, $this->draft())->assertForbidden();
        $this->deleteJson($url.'/3', ['version' => 1])->assertForbidden();
        $this->putJson(self::HOME.'/settings', ['enabled' => false])->assertForbidden();
        $this->login(3);
        $this->getJson(self::HOME.self::PERIOD)->assertNotFound();
        $this->login(1);
        $this->putJson(self::HOME.'/settings', ['enabled' => false])->assertNoContent();
        $this->getJson(self::HOME)->assertExactJson(['enabled' => false]);
        $this->getJson(self::HOME.'/export/csv'.self::PERIOD)->assertNotFound();
        $this->assertStringNotContainsString('DEMO', DB::table('finance_audits')->get()->toJson());
    }

    public function test_month_end_idempotency_and_stop(): void
    {
        $this->postJson(self::HOME.'/transactions', $this->draft(['occurred_on' => '2026-01-31', 'monthly' => true]))->assertNoContent();
        foreach ([1, 2] as $n) {
            $this->postJson(self::HOME.'/sync')->assertJsonPath('more', false);
        }
        $this->getJson(self::HOME.self::PERIOD)->assertJsonPath('items.0.occurred_on', '2026-03-31')->assertJsonPath('items.1.occurred_on', '2026-02-28')->assertJsonPath('expense', '63')->assertJsonPath('spent', '21');
        $this->deleteJson(self::HOME.'/recurring/1')->assertNoContent();
        $this->travel(40)->days();
        $this->postJson(self::HOME.'/sync')->assertOk();
        $this->assertDatabaseCount('transactions', 3);
    }

    public function test_range_export_and_transfer_rollback(): void
    {
        $url = self::HOME.'/transactions';
        $this->postJson($url, $this->draft(['kind' => 'transfer', 'to_wallet_id' => 2, 'note' => 'PAIR']))->assertNoContent();
        $this->putJson($url.'/1', $this->draft(['version' => 1, 'wallet_id' => 999]))->assertNotFound();
        $this->postJson($url, $this->draft(['occurred_on' => '2025-10-01', 'note' => 'EARLIER']))->assertNoContent();
        $this->getJson(self::HOME.self::PERIOD)->assertJsonPath('count', 1)->assertJsonPath('expense', '0')->assertJsonPath('wallets.1.balance', '121');
        $file = $this->get(self::HOME.'/export/csv'.self::PERIOD)->assertOk()->baseResponse->getFile()->getPathname();
        $csv = file_get_contents($file);
        unlink($file);
        $this->assertSame(1, substr_count($csv, 'PAIR'));
        $this->assertStringNotContainsString('EARLIER', $csv);
        $this->login(2);
        $this->postJson(self::HOME.'/transactions', $this->draft(['monthly' => true]))->assertNoContent();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->delete();
        $this->getJson(self::HOME.self::PERIOD)->assertNotFound();
        $this->login(1);
        $this->travel(35)->days();
        $this->postJson(self::HOME.'/sync')->assertOk();
        $this->assertDatabaseCount('transactions', 4);
        $this->assertDatabaseHas('recurring_transactions', ['created_by' => 2, 'next_on' => null]);
    }

    public function test_large_history_and_index(): void
    {
        for ($batch = 0; $batch < 500; $batch++) {
            $rows = [];
            for ($i = 0; $i < 200; $i++) {
                $rows[] = ['book_id' => 1, 'created_by' => 1, 'wallet_id' => 1, 'category_id' => 1, 'kind' => 'expense', 'amount' => 999999999999, 'occurred_on' => sprintf('%04d-%02d-01', 2020 + $batch % 5, 1 + $i % 12)];
            }
            DB::table('transactions')->insert($rows);
        }
        $this->getJson(self::HOME.'?from=2020-01-01&to=2024-12-31&page=5000')->assertJsonCount(20, 'items')->assertJsonPath('last_page', 5000)->assertJsonPath('expense', '99999999999900000')->assertJsonPath('wallets.0.balance', '-99999999999899900');
        $plan = DB::select('EXPLAIN QUERY PLAN SELECT id FROM transactions WHERE book_id=1 AND occurred_on BETWEEN ? AND ? ORDER BY occurred_on DESC,id DESC LIMIT 20', ['2020-01-01', '2024-12-31']);
        $this->assertStringContainsString('transactions_book_id_occurred_on_id_index', json_encode($plan));
    }

    public function test_page_keys_before_joins_preserve_transfer_and_totals(): void
    {
        for ($i = 0; $i < 21; $i++) {
            $this->postJson(self::HOME.'/transactions', $this->draft())->assertNoContent();
        }
        $this->postJson(self::HOME.'/transactions', $this->draft(['kind' => 'transfer', 'to_wallet_id' => 2, 'amount' => 45]))->assertNoContent();
        $this->getJson(self::HOME.self::PERIOD)->assertJsonPath('count', 22)->assertJsonPath('expense', '441')->assertJsonPath('items.0.destination', 'B')->assertJsonCount(20, 'items');
        $this->getJson(self::HOME.self::PERIOD.'&page=2')->assertJsonCount(2, 'items')->assertJsonPath('items.0.id', 2)->assertJsonPath('items.1.id', 1)->assertJsonPath('expense', '441');
    }
}
