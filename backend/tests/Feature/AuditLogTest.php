<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\ExcuseRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    public function test_create_update_delete_are_logged_with_only_changed_fields(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);

        $course = Course::create(['name' => 'Physics', 'code' => 'PHY']);
        $course->update(['code' => 'PHY1']);
        $course->delete();

        $logs = AuditLog::where('auditable_type', $course->getMorphClass())->orderBy('id')->get();
        $this->assertSame(['created', 'updated', 'deleted'], $logs->pluck('action')->all());
        $this->assertSame($admin->id, $logs[1]->user_id);
        $this->assertSame(['code' => 'PHY'], $logs[1]->old_values);
        $this->assertSame(['code' => 'PHY1'], $logs[1]->new_values);
        $this->assertSame('Physics', $logs[2]->auditable_label);
    }

    public function test_passwords_are_never_logged(): void
    {
        $this->actingAs($this->makeUser('admin'));
        $user = $this->makeUser('student');
        $user->update(['password' => 'new-secret-123']);

        $this->assertFalse(AuditLog::where('auditable_id', $user->id)->where('action', 'updated')->exists());
        $this->assertStringNotContainsString('password', json_encode(AuditLog::pluck('new_values')));
    }

    public function test_lock_is_logged_as_locked(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $attendance = $this->makeAttendance($student, $cs);

        $this->actingAs($this->makeUser('admin'))->post("/admin/attendance/{$attendance->id}/lock")->assertRedirect();

        $this->assertTrue(AuditLog::where('action', 'locked')->where('auditable_id', $attendance->id)->exists());
    }

    public function test_excuse_approval_logs_decision_and_each_excused_record(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $attendance = $this->makeAttendance($student, $cs, 'absent');
        $excuse = ExcuseRequest::create(['student_id' => $student->id, 'attendance_id' => $attendance->id, 'reason' => 'Sick']);

        Sanctum::actingAs($cs->teacher);
        $this->putJson("/api/teacher/excuse-requests/{$excuse->id}/review", ['status' => 'approved'])->assertOk();

        $this->assertTrue(AuditLog::where('action', 'approved')->where('user_id', $cs->teacher->id)->exists());
        $change = AuditLog::where('auditable_type', (new Attendance)->getMorphClass())->where('action', 'updated')->first();
        $this->assertSame('excused', $change->new_values['status']);
    }

    public function test_logins_and_failures_are_logged(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->postJson('/api/login', ['email' => $teacher->email, 'password' => 'wrong'])->assertStatus(422);
        $this->postJson('/api/login', ['email' => $teacher->email, 'password' => 'password'])->assertOk();

        $this->assertTrue(AuditLog::where('action', 'login_failed')->where('auditable_label', $teacher->email)->exists());
        $this->assertTrue(AuditLog::where('action', 'login')->where('user_id', $teacher->id)->exists());
    }

    public function test_admin_page_filters_and_is_admin_only(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);
        Course::create(['name' => 'Physics', 'code' => 'PHY']);

        $this->get('/admin/audit-logs?filter[action]=created&filter[search]=Physics')->assertOk()
            ->assertInertia(fn ($page) => $page->component('AuditLogs/Index', false)->has('logs.data', 1));

        $this->actingAs($this->makeUser('teacher'))->get('/admin/audit-logs')->assertForbidden();
    }
}
