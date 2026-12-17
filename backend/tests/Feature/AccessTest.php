<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function asUser(int $id)
    {
        auth()->forgetGuards();

        return $this->actingAs(User::findOrFail($id), 'web');
    }

    public function test_spaces_are_independent(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->get('/api/v1/me')->assertUnauthorized();
        $this->asUser(1)->getJson('/api/v1/me')->assertJsonMissing(['name' => 'Nhà Nắng'])->assertJsonPath('active.type', 'personal');
        foreach ([['household', 2], ['personal', 2], ['family_group', 2]] as [$type,$id]) {
            $this->putJson('/api/v1/me/space', compact('type', 'id'))->assertNotFound();
        }
        $url = '/api/v1/spaces/household/2';
        $this->getJson($url)->assertNotFound();
        $this->patchJson($url.'/members/3', ['role' => 'member'])->assertNotFound();
        $this->deleteJson($url.'/members/3')->assertNotFound();
        $this->postJson($url.'/invitations')->assertNotFound();
        $this->assertDatabaseHas('household_members', ['household_id' => 2, 'user_id' => 3, 'role' => 'viewer']);
        $this->postJson('/api/v1/spaces/household/3/invitations')->assertForbidden();
        $this->putJson('/api/v1/me/space', ['type' => 'household', 'id' => 3])->assertJsonPath('active.role', 'viewer');
        $this->getJson('/api/v1/me')->assertJsonPath('active.id', 3);
        $this->putJson('/api/v1/me/space', ['type' => 'family_group', 'id' => 1])->assertJsonPath('active.type', 'family_group');
    }

    public function test_owner_only_and_removal(): void
    {
        $url = '/api/v1/spaces/household/1';
        $this->asUser(2)->deleteJson($url.'/members/1')->assertForbidden();
        $this->asUser(1)->deleteJson($url.'/members/1')->assertForbidden();
        $this->patchJson($url.'/members/2', ['role' => 'viewer'])->assertNoContent();
        $this->deleteJson($url.'/members/2')->assertNoContent();
        $this->asUser(2)->getJson($url)->assertNotFound();
        $this->getJson('/api/v1/spaces/family_group/1')->assertOk();
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_invite_is_scoped_hashed_revocable_and_single_use(): void
    {
        $path = '/api/v1/spaces/household/1/invitations';
        $email = 'c@example.test';
        $this->asUser(1);
        $create = fn () => $this->postJson($path, ['email' => $email, 'role' => 'member'])->assertCreated()->json();
        $accept = '/api/v1/invitations/accept';
        $first = $create();
        $this->deleteJson('/api/v1/spaces/family_group/1/invitations/'.$first['id'])->assertNotFound();
        $this->deleteJson($path.'/'.$first['id'])->assertNoContent();
        $second = $create();
        $this->travel(49)->hours();
        $third = $create();
        $this->assertDatabaseHas('invitations', ['token_hash' => hash('sha256', $third['token'])]);
        $this->postJson($accept, $third + compact('email'))->assertNotFound();
        $this->asUser(3);
        foreach ([$first, $second] as $old) {
            $this->postJson($accept, $old + compact('email'))->assertNotFound();
        }
        $this->postJson($accept, $third + compact('email'))->assertNoContent();
        $this->postJson($accept, $third + compact('email'))->assertNotFound();
        $this->getJson('/api/v1/spaces/household/1')->assertOk();
    }

    public function test_auth_and_password(): void
    {
        $password = Str::random(24);
        $username = 'demo_a';
        User::find(1)->update(compact('password'));
        $this->postJson('/api/v1/register')->assertNotFound();
        $this->postJson('/api/v1/login', ['username' => $username, 'password' => Str::random()])->assertUnauthorized();
        $this->postJson('/api/v1/login', compact('username', 'password'))->assertOk();
        $next = Str::random(20);
        $this->putJson('/api/v1/me/password', ['current_password' => $password, 'password' => $next, 'password_confirmation' => $next])->assertNoContent();
        $this->postJson('/api/v1/logout')->assertNoContent();
        $this->assertGuest('web');
        auth()->forgetGuards();
        $this->postJson('/api/v1/login', compact('username', 'password'))->assertUnauthorized();
    }
}
