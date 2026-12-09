<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, BuildsSchoolData;

    public function test_student_can_log_in_and_gets_token(): void
    {
        $this->makeUser('student', ['email' => 's@test.com']);

        $this->postJson('/api/login', ['email' => 's@test.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'role']]);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->makeUser('student', ['email' => 's@test.com']);

        $this->postJson('/api/login', ['email' => 's@test.com', 'password' => 'wrong'])
            ->assertStatus(422);
    }

    public function test_admin_cannot_log_in_through_api(): void
    {
        $this->makeUser('admin', ['email' => 'a@test.com']);

        $this->postJson('/api/login', ['email' => 'a@test.com', 'password' => 'password'])
            ->assertStatus(422);
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'x@test.com', 'password' => 'bad']);
        }

        $this->postJson('/api/login', ['email' => 'x@test.com', 'password' => 'bad'])
            ->assertStatus(429);
    }

    public function test_guest_cannot_use_protected_api(): void
    {
        $this->getJson('/api/student/dashboard')->assertUnauthorized();
    }
}
