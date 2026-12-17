<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_and_join_by_invitation_only(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner, 'web');
        foreach (['household', 'family_group'] as $type) {
            $this->postJson('/api/v1/spaces/'.$type, ['name' => 'Demo'])->assertCreated()->assertJsonPath('id', 1);
            $this->assertDatabaseHas($type.'_members', ['role' => 'owner', 'user_id' => $owner->id]);
        }
        $email = 'new@example.test';
        $token = $this->postJson('/api/v1/spaces/family_group/1/invitations', ['role' => 'viewer', 'email' => $email])->assertCreated()->json('token');
        $this->postJson('/api/v1/logout')->assertNoContent();
        auth()->forgetGuards();
        auth()->shouldUse('web');
        $password = Str::random(24);
        $data = compact('password', 'email', 'token') + ['name' => 'Demo', 'username' => 'demo_new', 'password_confirmation' => $password];
        $this->postJson('/api/v1/invitations/accept', ['email' => 'wrong@example.test'] + $data)->assertNotFound();
        $this->postJson('/api/v1/invitations/accept', $data)->assertNoContent();
        $this->getJson('/api/v1/me')->assertJsonCount(2, 'spaces')->assertJsonPath('user.email', $email);
        $this->getJson('/api/v1/spaces/household/1')->assertNotFound();
        $this->getJson('/api/v1/spaces/family_group/1')->assertJsonPath('invitations', []);
    }

    public function test_login_is_throttled(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->postJson('/api/v1/login', [])->assertUnprocessable();
        }
        $this->postJson('/api/v1/login', [])->assertStatus(429);
    }
}
