<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_cannot_target_another_user_and_email_requires_password(): void
    {
        $secret = Str::random(24);
        $user = User::factory()->create(['password' => $secret, 'email' => 'demo@example.test']);
        $other = User::factory()->create(['email' => 'taken@example.test']);
        $url = '/api/v1/me/profile';
        $data = ['name' => 'Demo', 'email' => $user->email];
        $this->putJson($url, $data)->assertUnauthorized();
        $this->actingAs($user, 'web');
        $this->putJson($url, $data + ['user_id' => $other->id])->assertUnprocessable();
        $this->putJson($url, $data + ['role' => 'owner'])->assertUnprocessable();
        $this->putJson($url, $data)->assertJsonPath('user.name', 'Demo')->assertJsonPath('active.name', 'Demo');
        $data['email'] = 'new@example.test';
        $this->putJson($url, $data)->assertUnprocessable();
        $this->putJson($url, $data + ['current_password' => Str::random()])->assertUnprocessable();
        $data['current_password'] = $secret;
        $this->putJson($url, ['email' => strtoupper($other->email)] + $data)->assertUnprocessable();
        $this->putJson($url, $data)->assertStatus(429);
        $this->travel(61)->seconds();
        $this->putJson($url, $data)->assertOk()->assertJsonPath('user.email', 'new@example.test');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'email_verified_at' => null, 'email' => $data['email']]);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => $other->name, 'email' => $other->email]);
    }
}
