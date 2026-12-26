<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class DocumentFilesTest extends TestCase
{
    use RefreshDatabase;

    private const HOUSEHOLD_URL = '/api/v1/documents/household/1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    private function login(int $id): void
    {
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail($id), 'web');
    }

    private function document(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Giấy khai sinh bé demo',
            'category' => 'birth_certificate',
            'expires_on' => null,
            'lead_days' => [],
            'reminder_time' => '08:00',
            'note' => null,
        ], $overrides);
    }

    private function linkHousehold(int $family): void
    {
        DB::table('family_account_households')->insert([
            'family_group_id' => $family,
            'household_id' => 1,
            'approved_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'birth.pdf',
            "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF",
        );
    }

    public function test_private_household_attachment_can_be_shared_read_only_with_one_linked_family(): void
    {
        $this->login(1);
        $this->linkHousehold(1);
        $this->post(self::HOUSEHOLD_URL, $this->document([
            'shared_family_group_id' => 1,
            'lead_days_json' => '[]',
            'files' => [$this->pdf()],
        ]), ['Accept' => 'application/json'])->assertNoContent();

        $listed = $this->getJson(self::HOUSEHOLD_URL)
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('items.0.expires_on', null)
            ->assertJsonPath('items.0.shared_family_group_id', 1)
            ->assertJsonPath('items.0.shared_family_group_name', 'Đại gia đình Mùa Xuân')
            ->assertJsonCount(1, 'items.0.files')
            ->assertJsonCount(1, 'share_options');
        $file = $listed->json('items.0.files.0');
        $this->assertSame('application/pdf', $file['mime']);
        $this->assertArrayNotHasKey('path', $file);
        $stored = DB::table('document_deadline_files')->first();
        Storage::disk('local')->assertExists($stored->path);

        $this->getJson('/api/v1/documents/family_group/1')
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.can_manage', false);
        $this->get('/api/v1/documents/family_group/1/1/files/'.$file['id'])
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/api/v1/documents/family_group/1/1/files/not-a-number')->assertNotFound();
        $this->putJson('/api/v1/documents/family_group/1/1', $this->document(['version' => 1]))->assertNotFound();
        $this->postJson('/api/v1/documents/family_group/1', $this->document())->assertNotFound();

        $this->putJson(self::HOUSEHOLD_URL.'/1', $this->document([
            'version' => 1,
            'shared_family_group_id' => 1,
            'remove_file_ids' => [$file['id']],
        ]))->assertNoContent();
        $this->assertDatabaseCount('document_deadline_files', 0);
        Storage::disk('local')->assertMissing($stored->path);
    }

    public function test_sharing_is_limited_to_selected_group_and_link_revocation_removes_share_only(): void
    {
        $this->login(1);
        $this->linkHousehold(1);
        $family = DB::table('family_groups')->insertGetId(['name' => 'Nhóm demo', 'created_at' => now(), 'updated_at' => now()]);
        $outsider = DB::table('family_groups')->insertGetId(['name' => 'Nhóm không liên quan', 'created_at' => now(), 'updated_at' => now()]);
        foreach ([['user_id' => 1, 'role' => 'owner']] as $member) {
            DB::table('family_group_members')->insert($member + ['family_group_id' => $family, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->linkHousehold($family);
        $this->postJson(self::HOUSEHOLD_URL, $this->document(['shared_family_group_id' => 1]))
            ->assertNoContent();

        $this->getJson('/api/v1/documents/family_group/1')->assertOk()->assertJsonCount(1, 'items');
        $this->getJson('/api/v1/documents/family_group/'.$family)->assertOk()->assertJsonCount(0, 'items');
        $this->getJson('/api/v1/documents/family_group/'.$outsider)->assertNotFound();

        DB::table('family_account_households')->where(['family_group_id' => 1, 'household_id' => 1])->delete();
        $this->assertDatabaseCount('document_deadline_family_shares', 0);
        $this->getJson('/api/v1/documents/family_group/1')->assertOk()->assertJsonCount(0, 'items');
        $this->getJson(self::HOUSEHOLD_URL)->assertOk()->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.shared_family_group_id', null);
    }

    public function test_household_viewer_can_read_files_but_cannot_manage_and_loses_access_on_revocation(): void
    {
        $this->login(2);
        $this->post(self::HOUSEHOLD_URL, $this->document([
            'lead_days_json' => '[]',
            'files' => [$this->pdf()],
        ]), ['Accept' => 'application/json'])->assertNoContent();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->update(['role' => 'viewer']);
        $file = DB::table('document_deadline_files')->first();

        $this->getJson(self::HOUSEHOLD_URL)->assertOk()->assertJsonCount(1, 'items');
        $this->get('/api/v1/documents/household/1/1/files/'.$file->id)->assertOk();
        $this->deleteJson(self::HOUSEHOLD_URL.'/1', ['version' => 1])->assertForbidden();

        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->delete();
        $this->get('/api/v1/documents/household/1/1/files/'.$file->id)->assertNotFound();
    }

    public function test_non_expiring_documents_have_no_reminders_and_invalid_uploads_are_rejected(): void
    {
        $this->login(1);
        $this->postJson(self::HOUSEHOLD_URL, $this->document(['lead_days' => [7]]))->assertUnprocessable();
        $this->post(self::HOUSEHOLD_URL, $this->document([
            'lead_days_json' => '[]',
            'files' => [UploadedFile::fake()->create('notes.txt', 1, 'text/plain')],
        ]), ['Accept' => 'application/json'])->assertUnprocessable();
        $this->post(self::HOUSEHOLD_URL, $this->document([
            'lead_days_json' => '[]',
            'files' => array_fill(0, 6, $this->pdf()),
        ]), ['Accept' => 'application/json'])->assertUnprocessable();

        $this->assertDatabaseCount('document_deadlines', 0);
        $this->assertDatabaseCount('document_deadline_files', 0);
        Storage::disk('local')->assertDirectoryEmpty('document-files');
    }

    public function test_external_link_expires_after_24_hours_and_can_be_revoked(): void
    {
        $this->login(1);
        $this->post(self::HOUSEHOLD_URL, $this->document([
            'lead_days_json' => '[]',
            'files' => [$this->pdf()],
        ]), ['Accept' => 'application/json'])->assertNoContent();
        $file = DB::table('document_deadline_files')->value('id');
        $base = self::HOUSEHOLD_URL.'/1/files/'.$file.'/shares';
        $link = $this->postJson($base)->assertCreated()->json();
        $second = $this->postJson($base)->assertCreated()->json();
        $this->assertNotSame($link['token'], $second['token']);
        $this->getJson($base)->assertOk()->assertJsonCount(2, 'items')->assertJsonMissingPath('items.0.token');
        $this->getJson(self::HOUSEHOLD_URL.'/1/files/'.($file + 100).'/shares')->assertNotFound();
        $this->login(2);
        $this->postJson($base)->assertForbidden();
        $this->login(1);

        auth('web')->logout();
        $this->postJson('/api/v1/document-shares/view', ['token' => $link['token']])
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Content-Type', 'application/pdf');
        $this->login(1);
        $this->deleteJson($base.'/'.$link['id'])->assertNoContent();
        auth('web')->logout();
        $this->postJson('/api/v1/document-shares/view', ['token' => $link['token']])->assertNotFound();
        $this->travel(24)->hours();
        $this->postJson('/api/v1/document-shares/view', ['token' => $second['token']])->assertNotFound();
    }

    public function test_external_share_requires_management_rights_and_membership(): void
    {
        $this->login(2);
        $this->post(self::HOUSEHOLD_URL, $this->document([
            'lead_days_json' => '[]',
            'files' => [$this->pdf()],
        ]), ['Accept' => 'application/json'])->assertNoContent();
        $file = DB::table('document_deadline_files')->value('id');
        $base = self::HOUSEHOLD_URL.'/1/files/'.$file.'/shares';
        $link = $this->postJson($base)->assertCreated()->json();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->update(['role' => 'viewer']);
        $this->postJson($base)->assertForbidden();
        $this->deleteJson($base.'/'.$link['id'])->assertForbidden();
        auth('web')->logout();
        $this->postJson('/api/v1/document-shares/view', ['token' => $link['token']])->assertNotFound();

        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->delete();
        $this->assertDatabaseMissing('document_external_shares', ['id' => $link['id']]);
        $this->login(1);
        $this->deleteJson(self::HOUSEHOLD_URL.'/1', ['version' => 1])->assertNoContent();
        $this->assertDatabaseCount('document_external_shares', 0);
    }
}
