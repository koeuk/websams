<?php

namespace Tests\Concerns;

use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\ClassSubject;
use App\Models\Course;
use App\Models\QrSession;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Support\Str;

trait BuildsSchoolData
{
    protected function makeUser(string $role, array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => $role, 'status' => 'active'], $attrs));
    }

    protected function makeClassSubject(?User $teacher = null): ClassSubject
    {
        $course = Course::create(['name' => 'Computer Science', 'code' => 'CS-'.Str::random(5)]);
        $subject = Subject::create(['course_id' => $course->id, 'name' => 'Programming', 'code' => 'P-'.Str::random(5)]);
        $class = SchoolClass::create(['name' => 'Year 1-A', 'academic_year' => '2025-2026']);

        return ClassSubject::create([
            'school_class_id' => $class->id,
            'subject_id'      => $subject->id,
            'teacher_id'      => ($teacher ?? $this->makeUser('teacher'))->id,
        ]);
    }

    protected function enroll(User $student, ClassSubject $cs): void
    {
        ClassStudent::create(['school_class_id' => $cs->school_class_id, 'student_id' => $student->id]);
    }

    protected function makeTimeSlot(): TimeSlot
    {
        return TimeSlot::create(['name' => 'Morning 1', 'start_time' => '08:00', 'end_time' => '09:30', 'type' => 'morning']);
    }

    protected function makeSession(ClassSubject $cs, array $attrs = []): QrSession
    {
        return QrSession::create(array_merge([
            'class_subject_id' => $cs->id,
            'teacher_id'       => $cs->teacher_id,
            'time_slot_id'     => $this->makeTimeSlot()->id,
            'token'            => strtoupper(Str::random(6)),
            'date'             => now()->toDateString(),
            'expires_at'       => now()->addMinutes(15),
            'is_active'        => true,
        ], $attrs));
    }

    protected function makeAttendance(User $student, ClassSubject $cs, string $status = 'absent'): Attendance
    {
        return Attendance::create([
            'class_subject_id' => $cs->id,
            'student_id'       => $student->id,
            'date'             => now()->toDateString(),
            'time_slot_id'     => $this->makeTimeSlot()->id,
            'status'           => $status,
            'recorded_by'      => $cs->teacher_id,
        ]);
    }
}
