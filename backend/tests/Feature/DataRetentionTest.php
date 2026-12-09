<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class DataRetentionTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    public function test_deleting_a_student_keeps_their_attendance_history(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student', ['name' => 'Dara']);
        $cs = $this->makeClassSubject();
        $record = $this->makeAttendance($student, $cs);

        $this->actingAs($admin)->delete("/admin/users/{$student->id}")->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $student->id]);
        $this->assertDatabaseHas('attendances', ['id' => $record->id]);
        $this->assertSame('Dara', $record->fresh()->student->name);
    }

    public function test_deleting_a_teacher_keeps_records_they_took(): void
    {
        $admin = $this->makeUser('admin');
        $teacher = $this->makeUser('teacher', ['name' => 'Mr. Sok']);
        $cs = $this->makeClassSubject($teacher);
        $record = $this->makeAttendance($this->makeUser('student'), $cs);
        $record->update(['recorded_by' => $teacher->id]);

        $this->actingAs($admin)->delete("/admin/users/{$teacher->id}")->assertRedirect();

        $record = $record->fresh();
        $this->assertNotNull($record);
        $this->assertSame('Mr. Sok', $record->recorder->name);
        $this->assertSame('Mr. Sok', $record->classSubject->teacher->name);
    }

    public function test_deleted_student_is_hidden_from_active_lists_and_signed_out(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');
        $student->createToken('portal');

        $this->actingAs($admin)->delete("/admin/users/{$student->id}");

        $this->assertNull(User::find($student->id));
        $this->assertSame(0, $student->tokens()->count());
    }

    public function test_attendance_survives_class_subject_and_time_slot_removal(): void
    {
        $student = $this->makeUser('student');
        $cs = $this->makeClassSubject();
        $record = $this->makeAttendance($student, $cs);
        $record->update(['time_slot_id' => $this->makeTimeSlot()->id]);

        $cs->delete();              // soft delete
        $record->timeSlot->delete(); // soft delete

        $record = Attendance::with('classSubject.subject', 'timeSlot')->find($record->id);
        $this->assertNotNull($record->classSubject);
        $this->assertSame('Programming', $record->classSubject->subject->name);
        $this->assertNotNull($record->timeSlot);
        $this->assertSoftDeleted('class_subject', ['id' => $cs->id]);
    }

    public function test_hard_deleting_a_student_with_attendance_is_blocked(): void
    {
        $student = $this->makeUser('student');
        $this->makeAttendance($student, $this->makeClassSubject());

        $this->expectException(\Illuminate\Database\QueryException::class);
        $student->forceDelete();
    }
}
