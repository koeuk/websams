<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase, BuildsSchoolData;

    public function test_student_cannot_access_teacher_routes(): void
    {
        Sanctum::actingAs($this->makeUser('student'));

        $this->getJson('/api/teacher/classes')->assertForbidden();
    }

    public function test_teacher_cannot_access_student_routes(): void
    {
        Sanctum::actingAs($this->makeUser('teacher'));

        $this->getJson('/api/student/dashboard')->assertForbidden();
    }

    public function test_student_cannot_open_admin_panel(): void
    {
        $this->actingAs($this->makeUser('student'))
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_admin_can_open_admin_panel(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->get('/admin/dashboard')
            ->assertOk();
    }
}
