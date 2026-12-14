<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_and_repeat_seed(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('users', 3)->assertDatabaseCount('households', 3)->assertDatabaseCount('family_groups', 1)->assertDatabaseCount('household_members', 6);
        $this->getJson('/api/v1/health')->assertExactJson(['status' => 'ok']);
        $this->getJson('/api/v1/missing')->assertNotFound();
    }
}
