<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountProfilesTest extends TestCase
{
    use RefreshDatabase;

    private const TOOLS = '/api/v1/tools/family_group/1/people';

    private string $password = 'Only-a-fake-test-password-2026';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        User::findOrFail(1)->update(['password' => $this->password]);
        $this->login(1);
    }

    private function login(int $id): void
    {
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail($id), 'web');
    }

    private function profile(array $data = []): array
    {
        return $data + ['name' => 'Demo profile', 'email' => 'a@example.test'];
    }

    private function person(): void
    {
        $this->postJson(self::TOOLS, ['name' => 'Person demo', 'details' => []])->assertCreated();
        $this->putJson(self::TOOLS.'/1/account', ['version' => 1, 'user_id' => 1])->assertNoContent();
    }

    private function share(array $extra = []): array
    {
        return ['items' => [$extra + ['family_group_id' => 1, 'show_birth' => false, 'show_gender' => false, 'show_nickname' => false, 'show_avatar' => false]]];
    }

    public function test_private_fields_encrypted_identity_and_masked_owner_only(): void
    {
        $fields = ['birth_on' => '2000-04-12', 'gender' => 'male', 'nickname' => 'Nickname demo', 'national_id' => '000000000001'];
        $this->putJson('/api/v1/me/profile', $this->profile($fields))->assertUnprocessable();
        $this->putJson('/api/v1/me/profile', $this->profile($fields + ['current_password' => $this->password]))->assertOk()->assertJsonPath('user.national_id_masked', '••••••••0001')->assertJsonMissingPath('user.national_id');
        $raw = DB::table('users')->where('id', 1)->value('national_id');
        $this->assertNotEquals('000000000001', $raw);
        $this->assertEquals('000000000001', User::findOrFail(1)->national_id);
        $this->assertStringNotContainsString('national_id', User::findOrFail(1)->toJson());
        $this->putJson('/api/v1/me/profile', $this->profile())->assertOk()->assertJsonPath('user.nickname', 'Nickname demo');
        $this->travel(1)->minutes();
        $this->putJson('/api/v1/me/profile', $this->profile(['gender' => 'invalid']))->assertUnprocessable();
        $this->putJson('/api/v1/me/profile', $this->profile(['birth_on' => '2099-01-01']))->assertUnprocessable();
        $this->putJson('/api/v1/me/profile', $this->profile(['national_id' => '123']))->assertUnprocessable();
        $this->putJson('/api/v1/me/profile', $this->profile(['user_id' => 2]))->assertUnprocessable();
        $this->putJson('/api/v1/me/profile', $this->profile(['clear_national_id' => true, 'current_password' => $this->password]))->assertOk()->assertJsonPath('user.national_id_masked', null);
        $this->assertNull(DB::table('users')->where('id', 1)->value('national_id'));
    }

    public function test_family_account_link_and_individual_field_consent(): void
    {
        $this->putJson('/api/v1/me/profile', $this->profile(['birth_on' => '2000-04-12', 'gender' => 'male', 'nickname' => 'Nickname demo']))->assertOk();
        $this->person();
        $this->login(2);
        $this->getJson(self::TOOLS)->assertJsonPath('items.0.account_profile.birth_on', null)->assertJsonPath('items.0.account_profile.nickname', null);
        $this->putJson(self::TOOLS.'/1/account', ['version' => 2, 'user_id' => 2])->assertForbidden();
        $this->login(1);
        $this->putJson('/api/v1/me/profile-sharing', $this->share(['show_nickname' => true, 'show_gender' => true]))->assertNoContent();
        $this->getJson('/api/v1/me/profile-sharing')->assertJsonPath('items.0.show_birth', false)->assertJsonPath('items.0.show_nickname', true);
        $this->putJson('/api/v1/me/profile-sharing', $this->share(['family_group_id' => 999]))->assertNotFound();
        $this->login(2);
        $this->getJson(self::TOOLS.'/1')->assertJsonPath('record.account_profile.nickname', 'Nickname demo')->assertJsonPath('record.account_profile.gender', 'male')->assertJsonPath('record.account_profile.birth_on', null)->assertJsonMissingPath('record.account_profile.national_id');
        $this->login(1);
        $this->postJson(self::TOOLS, ['name' => 'Second person', 'details' => []])->assertCreated();
        $this->putJson(self::TOOLS.'/2/account', ['version' => 1, 'user_id' => 1])->assertConflict();
        $other = User::factory()->create();
        $this->putJson(self::TOOLS.'/2/account', ['version' => 1, 'user_id' => $other->id])->assertNotFound();
        $this->putJson('/api/v1/me/profile-sharing', $this->share())->assertNoContent();
        $this->login(2);
        $this->getJson(self::TOOLS.'/1')->assertJsonPath('record.account_profile.nickname', null);
        DB::table('family_group_members')->where(['family_group_id' => 1, 'user_id' => 2])->delete();
        $this->getJson(self::TOOLS)->assertNotFound();
    }

    public function test_avatar_private_file_validation_and_revocable_family_access(): void
    {
        Storage::fake('local');
        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('avatar.png', 640, 480)], ['Accept' => 'application/json'])->assertNoContent();
        $path = DB::table('users')->where('id', 1)->value('avatar_path');
        Storage::disk('local')->assertExists($path);
        $this->get('/api/v1/me/avatar')->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('Cache-Control', 'no-store, private');
        $this->person();
        $this->login(2);
        $this->get('/api/v1/profile-avatars/1?family=1')->assertNotFound();
        $this->login(1);
        $this->putJson('/api/v1/me/profile-sharing', $this->share(['show_avatar' => true]))->assertNoContent();
        $this->login(2);
        $this->get('/api/v1/profile-avatars/1?family=1')->assertOk();
        $this->get('/api/v1/profile-avatars/1?family=999')->assertNotFound();
        $this->login(1);
        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml')], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('too-wide.png', 2100, 50)], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->putJson('/api/v1/me/profile-sharing', $this->share())->assertNoContent();
        $this->login(2);
        $this->get('/api/v1/profile-avatars/1?family=1')->assertNotFound();
        $this->login(1);
        $this->deleteJson('/api/v1/me/avatar')->assertNoContent();
        Storage::disk('local')->assertMissing($path);
        $this->get('/api/v1/me/avatar')->assertNotFound();
    }

    public function test_removing_family_member_discards_old_consent(): void
    {
        $this->login(2);
        $this->putJson('/api/v1/me/profile-sharing', $this->share(['show_birth' => true]))->assertNoContent();
        $this->login(1);
        $this->deleteJson('/api/v1/spaces/family_group/1/members/2')->assertNoContent();
        $this->assertDatabaseMissing('profile_family_shares', ['user_id' => 2, 'family_group_id' => 1]);
    }
}
