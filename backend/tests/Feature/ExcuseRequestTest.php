<?php

namespace Tests\Feature;

use App\Models\ExcuseRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class ExcuseRequestTest extends TestCase
{
    use RefreshDatabase, BuildsSchoolData;

    public function test_student_can_submit_excuse_for_own_absence(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $attendance = $this->makeAttendance($student, $cs);

        Sanctum::actingAs($student);
        $this->postJson('/api/student/excuse-requests', [
            'attendance_id' => $attendance->id,
            'reason' => 'Sick',
        ])->assertCreated();

        $this->postJson('/api/student/excuse-requests', [
            'attendance_id' => $attendance->id,
            'reason' => 'Again',
        ])->assertStatus(422);
    }

    public function test_student_cannot_excuse_someone_elses_record(): void
    {
        $cs = $this->makeClassSubject();
        $attendance = $this->makeAttendance($this->makeUser('student'), $cs);

        Sanctum::actingAs($this->makeUser('student'));
        $this->postJson('/api/student/excuse-requests', [
            'attendance_id' => $attendance->id,
            'reason' => 'Sick',
        ])->assertForbidden();
    }

    public function test_teacher_approval_marks_attendance_excused(): void
    {
        $teacher = $this->makeUser('teacher');
        $cs = $this->makeClassSubject($teacher);
        $student = $this->makeUser('student');
        $attendance = $this->makeAttendance($student, $cs);
        $excuse = ExcuseRequest::create(['student_id' => $student->id, 'attendance_id' => $attendance->id, 'reason' => 'Sick']);

        Sanctum::actingAs($teacher);
        $this->putJson("/api/teacher/excuse-requests/{$excuse->id}/review", ['status' => 'approved'])->assertOk();

        $this->assertSame('approved', $excuse->fresh()->status);
        $this->assertSame('excused', $attendance->fresh()->status instanceof \BackedEnum ? $attendance->fresh()->status->value : $attendance->fresh()->status);
    }

    public function test_other_teacher_cannot_review(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $attendance = $this->makeAttendance($student, $cs);
        $excuse = ExcuseRequest::create(['student_id' => $student->id, 'attendance_id' => $attendance->id, 'reason' => 'Sick']);

        Sanctum::actingAs($this->makeUser('teacher'));
        $this->putJson("/api/teacher/excuse-requests/{$excuse->id}/review", ['status' => 'approved'])->assertForbidden();
    }
}
