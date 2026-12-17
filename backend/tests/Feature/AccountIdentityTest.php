<?php

namespace Tests\Feature;

use App\Models\User;
use App\Profiles\ManagedAccount;
use App\Spaces\Space;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_uses_normalized_username_and_optional_email(): void
    {
        $password = Str::random(24);
        $u = User::factory()->create(['username' => 'demo_login', 'email' => null, 'password' => $password]);
        $this->postJson('/api/v1/login', ['username' => 'DEMO_LOGIN', 'password' => $password])->assertOk()->assertJsonPath('user.id', $u->id)->assertJsonPath('user.email', null);
        $this->postJson('/api/v1/logout')->assertNoContent();
        auth()->forgetGuards();
        $this->postJson('/api/v1/login', ['email' => 'not-login@example.invalid', 'password' => $password])->assertUnprocessable();
        $this->postJson('/api/v1/login', ['username' => $u->username, 'password' => Str::random(24)])->assertUnauthorized();
    }

    public function test_contacts_are_optional_username_change_requires_password_and_identity_is_retired(): void
    {
        $password = Str::random(24);
        $u = User::factory()->create(['username' => 'demo_profile', 'email' => null, 'password' => $password]);
        $u->national_id = '000000000001';
        $u->save();
        $raw = DB::table('users')->where('id', $u->id)->value('national_id');
        $other = User::factory()->create(['username' => 'demo_taken', 'email' => null]);
        $this->actingAs($u, 'web');
        $base = ['name' => 'Demo profile', 'username' => $u->username, 'email' => null];
        $this->putJson('/api/v1/me/profile', $base + ['phone_1' => '0100 000 001', 'facebook' => 'demo.account'])->assertOk()->assertJsonPath('user.phone_1', '0100000001')->assertJsonMissingPath('user.national_id_masked')->assertJsonMissingPath('user.national_id');
        $this->putJson('/api/v1/me/profile', ['username' => 'demo_taken'] + $base)->assertUnprocessable();
        $this->putJson('/api/v1/me/profile', ['username' => 'demo_new'] + $base)->assertUnprocessable();
        $this->putJson('/api/v1/me/profile', $base + ['phone_1' => 'invalid'])->assertUnprocessable();
        $this->putJson('/api/v1/me/profile', $base + ['national_id' => '000000000002', 'current_password' => $password])->assertUnprocessable();
        $this->assertSame($raw, DB::table('users')->where('id', $u->id)->value('national_id'));
        $this->assertNull($other->fresh()->phone_1);
        $this->putJson('/api/v1/me/profile', ['username' => 'DEMO_NEW', 'current_password' => $password] + $base)->assertOk()->assertJsonPath('user.username', 'demo_new');
    }

    public function test_admin_scope_viewer_and_contact_revision(): void
    {
        $password = Str::random(24);
        $owner = User::factory()->create(['password' => $password]);
        $member = User::factory()->create(['email' => null]);
        $viewer = User::factory()->create();
        $outside = User::factory()->create();
        $family = DB::table('family_groups')->insertGetId(['name' => 'Demo family']);
        foreach ([[$owner, 'owner'], [$member, 'member'], [$viewer, 'viewer']] as [$u, $role]) {
            Space::Family->add($family, $u->id, $role);
        }
        $this->actingAs($owner, 'web');
        $url = '/api/v1/family-administration/'.$family.'/accounts/';
        $data = ['name' => $member->name, 'email' => null, 'username' => $member->username, 'phone_2' => '0100000002', 'revision' => ManagedAccount::revision($member->fresh()), 'current_password' => $password];
        $this->postJson($url.$member->id.'/profile', $data)->assertNoContent();
        $this->postJson($url.$member->id.'/profile', $data)->assertConflict();
        $this->postJson($url.$outside->id.'/profile', $data)->assertNotFound();
        $this->actingAs($viewer, 'web')->postJson($url.$member->id.'/profile', $data)->assertForbidden();
        $this->getJson('/api/v1/family-administration/'.$family)->assertOk()->assertJsonPath('members', []);
        $this->assertSame('0100000002', $member->fresh()->phone_2);
    }
}
