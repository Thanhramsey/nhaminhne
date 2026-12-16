<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChildrenTest extends TestCase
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

    private function profile(): array
    {
        return ['name' => 'Bé demo', 'birth_on' => '2025-01-01', 'note' => 'Dữ liệu giả'];
    }

    private function record(array $extra = []): array
    {
        return $extra + ['version' => 1, 'kind' => 'growth', 'status' => 'done', 'recorded_on' => '2026-01-01', 'title' => 'Đo thử', 'height_cm' => '75.5', 'weight_kg' => '9.125'];
    }

    public function test_private_records_versions_and_delete(): void
    {
        $u = '/api/v1/children';
        $this->postJson($u, $this->profile())->assertNoContent();
        $this->postJson($u.'/1/records', $this->record())->assertNoContent();
        $this->getJson($u.'/1/records')->assertJsonCount(1, 'items')->assertJsonPath('child.version', 2);
        $this->postJson($u.'/1/records', $this->record())->assertConflict();
        $this->putJson($u.'/1/records/1', $this->record(['version' => 2, 'weight_kg' => '9.200']))->assertNoContent();
        $this->login(2);
        $this->getJson($u)->assertJsonCount(0, 'items');
        $this->getJson($u.'/1/records')->assertNotFound();
        $this->putJson($u.'/1', ['version' => 3] + $this->profile())->assertNotFound();
        $this->deleteJson($u.'/1', ['version' => 3, 'confirmation' => 'Bé demo'])->assertNotFound();
        $this->postJson($u.'/1/records', $this->record(['version' => 3]))->assertNotFound();
        $this->deleteJson($u.'/1/records/1', ['version' => 3])->assertNotFound();
        $this->login(1);
        $this->putJson($u.'/1', ['version' => 3, 'birth_on' => '2025-02-01'] + $this->profile())->assertUnprocessable();
        $this->deleteJson($u.'/1', ['version' => 3, 'confirmation' => 'Sai'])->assertUnprocessable();
        $this->deleteJson($u.'/1', ['version' => 3, 'confirmation' => 'Bé demo'])->assertNoContent();
        $this->assertDatabaseCount('child_records', 0);
        $this->assertStringNotContainsString('Bé demo', DB::table('child_audits')->get()->toJson());
    }

    public function test_parent_entered_schedule_and_invalid_measurements(): void
    {
        $u = '/api/v1/children';
        $this->postJson($u, $this->profile())->assertNoContent();
        foreach ([['height_cm' => '75.55'], ['weight_kg' => '-1'], ['recorded_on' => '2024-12-31'], ['status' => 'planned']] as $bad) {
            $this->postJson($u.'/1/records', $this->record($bad))->assertUnprocessable();
        }
        $this->postJson($u.'/1/records', $this->record(['recorded_on' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString()]))->assertUnprocessable();
        $this->postJson($u.'/1/records', $this->record(['kind' => 'vaccine', 'status' => 'planned', 'recorded_on' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString()]))->assertNoContent();
        $this->getJson($u.'/1/records')->assertJsonPath('items.0.height_cm', null);
        $this->deleteJson($u.'/1/records/1', ['version' => 2])->assertNoContent();
    }

    public function test_shared_household_read_only_including_viewer_and_other_tenant_denied(): void
    {
        $u = '/api/v1/children';
        $this->postJson($u, ['shared_household_id' => 1] + $this->profile())->assertNoContent();
        $this->postJson($u.'/1/records', $this->record())->assertNoContent();
        $this->postJson($u, $this->profile())->assertNoContent();
        $this->getJson($u.'?household=1')->assertJsonCount(1, 'items')->assertJsonPath('items.0.can_manage', true);
        $this->login(2);
        $this->getJson($u)->assertJsonCount(0, 'items');
        $this->getJson($u.'?household=1')->assertJsonCount(1, 'items')->assertJsonPath('items.0.can_manage', false)->assertJsonPath('items.0.shared_household_id', 1);
        $this->getJson($u.'/1/records?household=1')->assertJsonCount(1, 'items')->assertHeader('Cache-Control', 'no-store, private');
        $this->putJson($u.'/1', ['version' => 2, 'shared_household_id' => null] + $this->profile())->assertForbidden();
        $this->deleteJson($u.'/1', ['version' => 2, 'confirmation' => 'Bé demo'])->assertForbidden();
        $this->postJson($u.'/1/records', $this->record(['version' => 2]))->assertForbidden();
        $this->putJson($u.'/1/records/1', $this->record(['version' => 2]))->assertForbidden();
        $this->deleteJson($u.'/1/records/1', ['version' => 2])->assertForbidden();
        $this->getJson($u.'/2/records')->assertNotFound();
        $this->getJson($u.'?household=3')->assertNotFound();
        $this->getJson($u.'/1/records?household=2')->assertNotFound();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->update(['role' => 'viewer']);
        $this->getJson($u.'/1/records')->assertOk();
        $this->postJson($u, ['shared_household_id' => 1] + $this->profile())->assertForbidden();
        $this->login(3);
        $this->getJson($u.'?household=1')->assertNotFound();
        $this->getJson($u.'/1/records')->assertNotFound();
        $this->putJson($u.'/1', ['version' => 2] + $this->profile())->assertNotFound();
        $this->assertDatabaseCount('child_profiles', 2);
        $this->assertDatabaseCount('child_records', 1);
        $this->login(1);
        $this->deleteJson($u.'/1', ['version' => 2, 'confirmation' => 'Bé demo'])->assertNoContent();
        $this->assertDatabaseCount('child_household_shares', 0);
        $this->assertDatabaseCount('child_records', 0);
    }

    public function test_sharing_requires_membership_and_can_be_revoked_without_changing_history(): void
    {
        $u = '/api/v1/children';
        $this->postJson($u, ['shared_household_id' => 2] + $this->profile())->assertNotFound();
        $this->postJson($u, ['shared_household_id' => 3] + $this->profile())->assertForbidden();
        $this->postJson($u, ['shared_household_id' => 1] + $this->profile())->assertNoContent();
        $this->postJson($u.'/1/records', $this->record())->assertNoContent();
        $this->putJson($u.'/1', ['version' => 1, 'shared_household_id' => null] + $this->profile())->assertConflict();
        $this->putJson($u.'/1', ['version' => 2] + $this->profile())->assertNoContent();
        $this->assertDatabaseCount('child_household_shares', 1);
        $this->putJson($u.'/1', ['version' => 3, 'shared_household_id' => null] + $this->profile())->assertNoContent();
        $this->assertDatabaseCount('child_household_shares', 0);
        $this->assertDatabaseCount('child_records', 1);
        $this->login(2);
        $this->getJson($u.'/1/records')->assertNotFound();
        $this->getJson($u.'?household=1')->assertJsonCount(0, 'items');
    }

    public function test_removing_reader_revokes_access_and_removing_creator_cascades_consent(): void
    {
        $u = '/api/v1/children';
        $this->postJson($u, ['shared_household_id' => 1] + $this->profile())->assertNoContent();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->delete();
        $this->login(2);
        $this->getJson($u.'/1/records')->assertNotFound();
        $this->getJson($u.'?household=1')->assertNotFound();
        $this->postJson($u, ['shared_household_id' => 2] + $this->profile())->assertNoContent();
        DB::table('household_members')->where(['household_id' => 2, 'user_id' => 2])->delete();
        $this->assertDatabaseMissing('child_household_shares', ['child_id' => 2]);
        $this->getJson($u.'/2/records')->assertOk();
        $this->assertDatabaseCount('child_profiles', 2);
        DB::table('household_members')->insert(['household_id' => 2, 'user_id' => 2, 'role' => 'owner', 'created_at' => now(), 'updated_at' => now()]);
        $this->login(3);
        $this->getJson($u.'/2/records')->assertNotFound();
    }

    public function test_selected_editor_can_write_records_but_never_manage_profile_or_permissions(): void
    {
        $u = '/api/v1/children';
        $this->postJson($u, ['shared_household_id' => 1, 'editor_ids' => [2]] + $this->profile())->assertNoContent();
        $this->login(2);
        $this->getJson($u.'/1/records')->assertJsonPath('child.can_manage', false)->assertJsonPath('child.can_edit_records', true)->assertJsonPath('child.editor_ids', []);
        $this->postJson($u.'/1/records', $this->record())->assertNoContent();
        $this->getJson($u.'/1/records')->assertJsonPath('child.version', 2);
        $this->assertDatabaseHas('child_audits', ['owner_user_id' => 1, 'actor_user_id' => 2, 'action' => 'children.record-create']);
        $this->putJson($u.'/1/records/1', $this->record(['version' => 1]))->assertConflict();
        $this->putJson($u.'/1/records/1', $this->record(['version' => 2, 'title' => 'Sửa thử']))->assertNoContent();
        $this->putJson($u.'/1', ['version' => 3, 'editor_ids' => []] + $this->profile())->assertForbidden();
        $this->deleteJson($u.'/1', ['version' => 3, 'confirmation' => 'Bé demo'])->assertForbidden();
        $this->deleteJson($u.'/1/records/1', ['version' => 3])->assertNoContent();
        $this->getJson($u.'/1/records')->assertJsonPath('child.version', 4)->assertJsonCount(0, 'items');
        $this->login(1);
        $this->putJson($u.'/1', ['version' => 4, 'editor_ids' => []] + $this->profile())->assertNoContent();
        $this->login(2);
        $this->getJson($u.'/1/records')->assertJsonPath('child.can_edit_records', false);
        $this->postJson($u.'/1/records', $this->record(['version' => 5]))->assertForbidden();
    }

    public function test_editor_grants_validate_scope_roles_and_revoke_with_membership_or_share(): void
    {
        $u = '/api/v1/children';
        $this->postJson($u, ['shared_household_id' => 1, 'editor_ids' => [3]] + $this->profile())->assertNotFound();
        $this->postJson($u, ['editor_ids' => [2]] + $this->profile())->assertUnprocessable();
        $this->postJson($u, ['shared_household_id' => 1, 'editor_ids' => [1]] + $this->profile())->assertUnprocessable();
        $this->postJson($u, ['shared_household_id' => 1, 'editor_ids' => [2, 2]] + $this->profile())->assertUnprocessable();
        $this->postJson($u, ['shared_household_id' => 1, 'editor_ids' => [2]] + $this->profile())->assertNoContent();
        $this->putJson($u.'/1', ['version' => 1, 'name' => 'Đổi tên giả'] + $this->profile())->assertNoContent();
        $this->assertDatabaseCount('child_editors', 1);
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->update(['role' => 'viewer']);
        $this->login(2);
        $this->getJson($u.'/1/records')->assertJsonPath('child.can_edit_records', false);
        $this->postJson($u.'/1/records', $this->record(['version' => 2]))->assertForbidden();
        $this->login(1);
        $this->putJson($u.'/1', ['version' => 2, 'editor_ids' => [2]] + $this->profile())->assertUnprocessable();
        DB::table('household_members')->where(['household_id' => 1, 'user_id' => 2])->delete();
        $this->assertDatabaseCount('child_editors', 0);
        DB::table('household_members')->insert(['household_id' => 1, 'user_id' => 2, 'role' => 'member', 'created_at' => now(), 'updated_at' => now()]);
        $this->login(2);
        $this->getJson($u.'/1/records')->assertJsonPath('child.can_edit_records', false);
        $this->login(1);
        $this->putJson($u.'/1', ['version' => 2, 'editor_ids' => [2]] + $this->profile())->assertNoContent();
        $this->putJson($u.'/1', ['version' => 3, 'shared_household_id' => null] + $this->profile())->assertNoContent();
        $this->assertDatabaseCount('child_editors', 0);
        $this->login(2);
        $this->getJson($u.'/1/records')->assertNotFound();
    }
}
