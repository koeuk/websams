<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class UserProfileFieldsTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    public function test_admin_saves_extended_student_fields(): void
    {
        $course = Course::create(['name' => 'Computer Science', 'code' => 'CS']);

        $this->actingAs($this->makeUser('admin'))->post('/admin/users', [
            'name' => 'Sok Dara', 'name_km' => 'សុខ ដារ៉ា', 'email' => 'dara@example.com', 'password' => 'secret123',
            'role' => 'student', 'national_id' => '010203040', 'course_id' => $course->id, 'batch' => '2025',
            'guardian_name' => 'Sok Sophea', 'guardian_relationship' => 'mother', 'guardian_email' => 'mom@example.com',
            'emergency_contact_name' => 'Sok Sophea', 'emergency_contact_phone' => '012345678', 'locale' => 'km',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $user = User::where('email', 'dara@example.com')->first();
        $this->assertSame('សុខ ដារ៉ា', $user->name_km);
        $this->assertSame($course->id, $user->course->id);
        $this->assertSame('mother', $user->guardian_relationship);
        $this->assertSame('km', $user->locale);
    }

    public function test_invalid_choices_are_rejected(): void
    {
        $this->actingAs($this->makeUser('admin'))->post('/admin/users', [
            'name' => 'X', 'email' => 'x@example.com', 'password' => 'secret123', 'role' => 'teacher',
            'employment_type' => 'freelance', 'title' => 'Sir', 'locale' => 'fr',
        ])->assertSessionHasErrors(['employment_type', 'title', 'locale']);
    }

    public function test_login_records_last_login_without_audit_update(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->postJson('/api/login', ['email' => $teacher->email, 'password' => 'password'])->assertOk();

        $teacher->refresh();
        $this->assertNotNull($teacher->last_login_at);
        $this->assertSame('127.0.0.1', $teacher->last_login_ip);
        $this->assertFalse(\App\Models\AuditLog::where('auditable_id', $teacher->id)->where('action', 'updated')->exists());
    }

    public function test_student_updates_own_language_and_emergency_contact(): void
    {
        $student = $this->makeUser('student');
        Sanctum::actingAs($student);

        $this->post('/api/student/profile', [
            'locale' => 'zh', 'emergency_contact_name' => 'Uncle', 'emergency_contact_phone' => '099',
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertSame('zh', $student->fresh()->locale);
        $this->assertSame('Uncle', $student->fresh()->emergency_contact_name);
    }
}
