<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarBasisTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_authenticated_user_can_save_their_basis(): void
    {
        $url = '/api/v1/me/calendar-basis';
        $data = ['calendar_basis' => 'lunar-month'];
        $this->putJson($url, $data)->assertUnauthorized();
        $this->seed();
        $this->actingAs(User::findOrFail(1), 'web');
        $this->getJson('/api/v1/me')->assertJsonPath('user.calendar_basis', 'solar-term');
        $this->putJson($url, ['calendar_basis' => 'invalid'])->assertUnprocessable();
        foreach (['birth_year', 'user_id', 'household_id', 'family_group_id'] as $key) {
            $this->putJson($url, $data + [$key => 2])->assertUnprocessable();
        }
        $this->putJson($url, $data)->assertNoContent();
        $this->getJson('/api/v1/me')->assertJsonPath('user.calendar_basis', 'lunar-month');
        $this->assertDatabaseHas('users', ['id' => 2, 'calendar_basis' => 'solar-term']);
        auth()->forgetGuards();
        $this->actingAs(User::findOrFail(2), 'web');
        $this->getJson('/api/v1/me')->assertJsonMissing(['calendar_basis' => 'lunar-month']);
    }
}
