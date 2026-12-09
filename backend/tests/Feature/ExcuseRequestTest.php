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

    public function test_student_can_request_in_advance_with_attachment(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);

        Sanctum::actingAs($student);
        $this->post('/api/student/excuse-requests', [
            'class_subject_id' => $cs->id,
            'date_from'        => now()->addDays(2)->toDateString(),
            'date_to'          => now()->addDays(3)->toDateString(),
            'type'             => 'sick',
            'reason'           => 'Surgery',
            'attachment'       => \Illuminate\Http\UploadedFile::fake()->create('note.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $excuse = ExcuseRequest::first();
        $this->assertNull($excuse->attendance_id);
        $this->assertSame('sick', $excuse->type);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($excuse->attachment_path);
    }

    public function test_advance_request_requires_enrollment(): void
    {
        Sanctum::actingAs($this->makeUser('student'));
        $this->postJson('/api/student/excuse-requests', [
            'class_subject_id' => $this->makeClassSubject()->id,
            'date_from'        => now()->addDay()->toDateString(),
            'reason'           => 'Trip',
        ])->assertForbidden();
    }

    public function test_approved_advance_excuse_turns_later_absence_into_excused(): void
    {
        $teacher = $this->makeUser('teacher');
        $cs = $this->makeClassSubject($teacher);
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $day = now()->addDays(2)->toDateString();
        $excuse = ExcuseRequest::create([
            'student_id' => $student->id, 'class_subject_id' => $cs->id,
            'date_from' => $day, 'date_to' => $day, 'reason' => 'Trip',
        ]);

        Sanctum::actingAs($teacher);
        $this->putJson("/api/teacher/excuse-requests/{$excuse->id}/review", ['status' => 'approved'])->assertOk();

        $this->postJson('/api/teacher/attendance', [
            'class_subject_id' => $cs->id, 'date' => $day, 'time_slot_id' => $this->makeTimeSlot()->id,
            'attendances' => [['student_id' => $student->id, 'status' => 'absent']],
        ])->assertOk();

        $this->assertSame('excused', \App\Models\Attendance::first()->status instanceof \BackedEnum
            ? \App\Models\Attendance::first()->status->value
            : \App\Models\Attendance::first()->status);
    }
}
