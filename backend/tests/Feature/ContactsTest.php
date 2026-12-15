<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContactsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/households/1/contacts';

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

    private function contact(array $data = []): array
    {
        return $data + ['name' => 'Thợ demo', 'category' => 'repair', 'visibility' => 'private', 'organization' => 'Dịch vụ demo', 'phone' => '0000000000', 'email' => 'demo@example.test', 'website' => 'https://example.test', 'address' => 'Kho demo', 'note' => 'Thử nghiệm'];
    }

    public function test_private_shared_search_and_revocation(): void
    {
        $url = self::URL;
        $this->postJson($url, $this->contact())->assertNoContent();
        $this->postJson($url, $this->contact(['name' => 'Gara demo', 'category' => 'garage', 'visibility' => 'household']))->assertNoContent();
        $this->getJson($url.'?q=00000')->assertJsonCount(2, 'items');
        $this->login(2);
        $this->getJson($url)->assertJsonCount(1, 'items')->assertJsonPath('items.0.name', 'Gara demo');
        $this->putJson($url.'/1', ['version' => 1] + $this->contact())->assertNotFound();
        $this->deleteJson($url.'/1', ['version' => 1])->assertNotFound();
        $this->putJson($url.'/2', ['version' => 1] + $this->contact(['visibility' => 'household']))->assertForbidden();
        $this->login(1);
        $this->putJson($url.'/2', ['version' => 1] + $this->contact(['visibility' => 'private']))->assertNoContent();
        $this->putJson($url.'/2', ['version' => 1] + $this->contact())->assertConflict();
        $this->login(2);
        $this->getJson($url)->assertJsonCount(0, 'items');
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->delete();
        $this->getJson($url)->assertNotFound();
        $this->assertStringNotContainsString('0000000000', DB::table('audit_logs')->get()->toJson());
    }

    public function test_owner_cannot_read_private_or_change_author_sharing_and_viewer_is_read_only(): void
    {
        $this->login(2);
        $url = self::URL;
        $this->postJson($url, $this->contact())->assertNoContent();
        $this->postJson($url, $this->contact(['visibility' => 'household']))->assertNoContent();
        $this->login(1);
        $this->getJson($url)->assertJsonCount(1, 'items');
        $this->deleteJson($url.'/1', ['version' => 1])->assertNotFound();
        $this->putJson($url.'/2', ['version' => 1] + $this->contact())->assertForbidden();
        $this->putJson($url.'/2', ['version' => 1] + $this->contact(['visibility' => 'household', 'name' => 'Sửa demo']))->assertNoContent();
        $this->deleteJson($url.'/2', ['version' => 2])->assertNoContent();
        $this->postJson('/api/v1/households/3/contacts', $this->contact())->assertForbidden();
        $this->login(3);
        $this->getJson($url)->assertNotFound();
        $this->deleteJson($url.'/1', ['version' => 1])->assertNotFound();
    }

    public function test_input_validation(): void
    {
        foreach ([['phone' => '<script>demo</script>'], ['website' => 'javascript:alert(1)'], ['email' => 'invalid'], ['visibility' => 'public']] as $bad) {
            $this->postJson(self::URL, $this->contact($bad))->assertUnprocessable();
        }
        $this->assertDatabaseCount('contacts',0);
    }
}
