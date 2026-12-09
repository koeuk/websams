<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Semester;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class AcademicStructureTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    public function test_academic_year_string_resolves_to_a_linked_year(): void
    {
        $class = SchoolClass::create(['name' => 'Year 1-A', 'academic_year' => '2026-2027']);
        $semester = Semester::create(['name' => 'S1', 'academic_year' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-01-31']);

        $this->assertSame(1, AcademicYear::count());
        $this->assertSame($class->academic_year_id, $semester->academic_year_id);
        $this->assertSame('2026-2027', $class->fresh()->academic_year);
        $this->assertSame('2026-09-01', AcademicYear::first()->start_date->toDateString());
    }

    public function test_only_one_current_semester_and_year(): void
    {
        $a = Semester::create(['name' => 'S1', 'academic_year' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-01-31', 'is_current' => true]);
        $b = Semester::create(['name' => 'S2', 'academic_year' => '2026-2027', 'start_date' => '2027-02-01', 'end_date' => '2027-06-30', 'is_current' => true]);

        $this->assertFalse($a->fresh()->is_current);
        $this->assertTrue($b->fresh()->is_current);
    }

    public function test_unenrolling_keeps_the_enrollment_as_dropped(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');
        $cs = $this->makeClassSubject();
        $this->enroll($student, $cs);
        $row = ClassStudent::first();

        $this->actingAs($admin)->delete("/admin/class-students/{$row->id}")->assertRedirect();

        $row->refresh();
        $this->assertSame('dropped', $row->status);
        $this->assertNotNull($row->left_at);
        $this->assertCount(0, $cs->schoolClass->students);
        $this->assertCount(1, $cs->schoolClass->allStudents);
        $this->assertCount(0, $student->enrolledClasses);
    }

    public function test_re_enrolling_reactivates_the_same_row(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');
        $cs = $this->makeClassSubject();
        ClassStudent::create(['school_class_id' => $cs->school_class_id, 'student_id' => $student->id, 'status' => 'dropped']);

        $this->actingAs($admin)->post('/admin/class-students', ['school_class_id' => $cs->school_class_id, 'student_id' => $student->id]);

        $this->assertSame(1, ClassStudent::count());
        $this->assertSame('active', ClassStudent::first()->status);
    }

    public function test_class_capacity_is_enforced(): void
    {
        $admin = $this->makeUser('admin');
        $cs = $this->makeClassSubject();
        $cs->schoolClass->update(['capacity' => 1]);
        $this->enroll($this->makeUser('student'), $cs);

        $this->actingAs($admin)
            ->post('/admin/class-students', ['school_class_id' => $cs->school_class_id, 'student_id' => $this->makeUser('student')->id])
            ->assertSessionHas('error');

        $this->assertSame(1, ClassStudent::count());
    }

    public function test_dropped_student_cannot_use_attendance_token(): void
    {
        $student = $this->makeUser('student');
        $cs = $this->makeClassSubject();
        ClassStudent::create(['school_class_id' => $cs->school_class_id, 'student_id' => $student->id, 'status' => 'dropped']);
        $session = $this->makeSession($cs);

        \Laravel\Sanctum\Sanctum::actingAs($student);
        $this->postJson('/api/student/attend', ['token' => $session->token])->assertForbidden();
    }

    public function test_schedule_effective_range(): void
    {
        $cs = $this->makeClassSubject();
        $slot = $this->makeTimeSlot();
        Schedule::create(['class_subject_id' => $cs->id, 'time_slot_id' => $slot->id, 'day_of_week' => 'mon', 'effective_from' => '2026-01-01', 'effective_to' => '2026-06-30']);
        Schedule::create(['class_subject_id' => $cs->id, 'time_slot_id' => $slot->id, 'day_of_week' => 'mon', 'is_active' => false]);

        $this->assertSame(1, Schedule::effectiveOn('2026-03-02')->count());
        $this->assertSame(0, Schedule::effectiveOn('2026-07-06')->count());
    }

    public function test_academic_year_with_classes_cannot_be_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $class = SchoolClass::create(['name' => 'Y1', 'academic_year' => '2026-2027']);

        $this->actingAs($admin)->delete("/admin/academic-years/{$class->academic_year_id}")->assertSessionHas('error');
        $this->assertSame(1, AcademicYear::count());
    }
}
