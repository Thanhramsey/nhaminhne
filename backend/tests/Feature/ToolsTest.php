<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ToolsTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_graph_cycle_scope_and_reminders(): void
    {
        $url = '/api/v1/tools/family_group/1/people';
        foreach (['A', 'B', 'C'] as $name) {
            $this->postJson($url, ['name' => $name, 'details' => ['note' => 'Demo']])->assertCreated();
        }
        $edge = ['from_person_id' => 1, 'to_person_id' => 2, 'kind' => 'parent'];
        $this->postJson($url.'/relationships', $edge)->assertNoContent();
        $this->postJson($url.'/relationships', ['from_person_id' => 2, 'to_person_id' => 3, 'kind' => 'parent'])->assertNoContent();
        $this->postJson($url.'/relationships', ['from_person_id' => 3, 'to_person_id' => 1, 'kind' => 'parent'])->assertUnprocessable();
        $this->postJson($url.'/relationships', ['to_person_id' => 1] + $edge)->assertUnprocessable();
        $body = ['name' => 'A', 'version' => 1, 'details' => ['birth' => '2001-01-01', 'death' => '2026-01-01'], 'reminder' => ['date' => '2026-01-01', 'label' => 'Ngày giỗ', 'recurrence' => 'lunar']];
        $this->putJson($url.'/1', $body)->assertNoContent();
        $this->assertDatabaseHas('events', ['family_group_id' => 1, 'recurrence' => 'lunar']);
        $this->putJson($url.'/1', $body)->assertConflict();
        $this->putJson($url.'/1', ['version' => 2, 'reminder' => null] + $body)->assertNoContent();
        $this->assertDatabaseCount('events', 0);
        $this->login(3);
        $this->getJson($url)->assertOk();
        $this->postJson($url, ['name' => 'D', 'details' => []])->assertForbidden();
        $this->getJson('/api/v1/tools/household/1/assets')->assertNotFound();
        $this->getJson('/api/v1/tools/personal/1/bills')->assertNotFound();
    }

    public function test_vehicle_full_tank_and_cross_log(): void
    {
        $url = '/api/v1/tools/household/1/vehicles';
        $this->postJson($url, ['name' => 'Demo', 'details' => ['odo' => 100]])->assertCreated();
        foreach ([[100, 10000, true], [150, 5000, false], [200, 10000, true]] as [$km,$ml,$full]) {
            $this->postJson($url.'/1/logs', ['day' => '2026-01-01', 'amount' => 100000, 'odo' => $km, 'millilitres' => $ml, 'full' => $full, 'kind' => 'fuel', 'request_id' => (string) Str::uuid()])->assertNoContent();
        }
        $this->getJson($url.'/1')->assertJsonPath('consumption', 15);
        $this->postJson($url.'/relationships', ['from_person_id' => 1, 'to_person_id' => 2, 'kind' => 'parent'])->assertNotFound();
        $this->postJson($url.'/1/logs', ['day' => '2026-01-01', 'amount' => 1, 'odo' => 50, 'kind' => 'repair', 'request_id' => (string) Str::uuid()])->assertUnprocessable();
        $this->login(2);
        $this->postJson($url.'/1/logs', [])->assertForbidden();
        $this->login(3);
        $this->getJson($url.'/1')->assertNotFound();
    }

    public function test_private_receipts_and_payment_log(): void
    {
        Storage::fake('local');
        $url = '/api/v1/tools/household/1/assets';
        $this->postJson($url, ['name' => 'Demo', 'details' => ['purchased' => '2026-01-01', 'warranty' => '2027-01-01']])->assertCreated();
        $this->post($url.'/1/attachments', ['file' => UploadedFile::fake()->createWithContent('test.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")])->assertNoContent();
        $this->get($url.'/1/attachments/1')->assertOk();
        $this->login(3);
        $this->get($url.'/1/attachments/1')->assertNotFound();
        $this->login(1);
        $this->postJson('/api/v1/tools/personal/1/bills', ['name' => 'Demo', 'details' => ['amount' => 100, 'due' => '2026-12-01', 'period' => 1]])->assertCreated();
        $this->postJson('/api/v1/tools/personal/1/bills/2/logs', ['day' => '2026-01-01', 'kind' => 'payment', 'amount' => 100, 'request_id' => (string) Str::uuid()])->assertNoContent();
        $this->getJson('/api/v1/tools/personal/1/bills/2')->assertJsonCount(1, 'logs');
        $this->assertDatabaseCount('transactions', 0);
    }
}
