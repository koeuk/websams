<?php

namespace Tests\Feature;

use App\Models\ExcuseRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class PortalSearchTest extends TestCase
{
    use RefreshDatabase, BuildsSchoolData;

    public function test_teacher_attendance_search_by_student_name(): void
    {
        $teacher = $this->makeUser('teacher');
        $cs = $this->makeClassSubject($teacher);
        $this->makeAttendance($this->makeUser('student', ['name' => 'Sokha Chan']), $cs);
        $this->makeAttendance($this->makeUser('student', ['name' => 'Dara Kim']), $cs);

        Sanctum::actingAs($teacher);
        $this->getJson('/api/teacher/attendance?filter[search]=Sokha')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.student.name', 'Sokha Chan');
    }

    public function test_teacher_search_never_returns_other_teachers_records(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeAttendance($this->makeUser('student', ['name' => 'Sokha Chan']), $this->makeClassSubject());

        Sanctum::actingAs($teacher);
        $this->getJson('/api/teacher/attendance?filter[search]=Sokha')->assertJsonCount(0, 'data');
    }

    public function test_teacher_excuse_search_by_reason(): void
    {
        $teacher = $this->makeUser('teacher');
        $cs = $this->makeClassSubject($teacher);
        foreach (['Fever', 'Family wedding'] as $reason) {
            $s = $this->makeUser('student');
            ExcuseRequest::create(['student_id' => $s->id, 'attendance_id' => $this->makeAttendance($s, $cs)->id, 'reason' => $reason]);
        }

        Sanctum::actingAs($teacher);
        $this->getJson('/api/teacher/excuse-requests?filter[search]=wedding')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reason', 'Family wedding');
    }

    public function test_student_attendance_search_and_status_filter(): void
    {
        $student = $this->makeUser('student');
        $cs = $this->makeClassSubject();
        $this->makeAttendance($student, $cs, 'present');
        $this->makeAttendance($student, $cs, 'absent');

        Sanctum::actingAs($student);
        $this->getJson('/api/student/attendance?filter[search]=Programming')->assertJsonCount(2, 'data');
        $this->getJson('/api/student/attendance?filter[status]=absent')->assertJsonCount(1, 'data');
    }

    public function test_student_excuse_search_and_paging(): void
    {
        $student = $this->makeUser('student');
        $cs = $this->makeClassSubject();
        for ($i = 0; $i < 22; $i++) {
            ExcuseRequest::create(['student_id' => $student->id, 'attendance_id' => $this->makeAttendance($student, $cs)->id, 'reason' => $i === 0 ? 'Dentist' : "Sick $i"]);
        }

        Sanctum::actingAs($student);
        $this->getJson('/api/student/excuse-requests?filter[search]=Dentist')->assertJsonCount(1, 'data');
        $this->getJson('/api/student/excuse-requests?page=2')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('last_page', 2);
    }

    public function test_student_attendance_flags_rows_that_already_have_an_excuse(): void
    {
        $student = $this->makeUser('student');
        $cs = $this->makeClassSubject();
        $excused = $this->makeAttendance($student, $cs, 'absent');
        $this->makeAttendance($student, $cs, 'absent');
        ExcuseRequest::create(['student_id' => $student->id, 'attendance_id' => $excused->id, 'reason' => 'Sick']);

        Sanctum::actingAs($student);
        $rows = collect($this->getJson('/api/student/attendance?filter[status]=absent')->json('data'))->keyBy('id');

        $this->assertTrue($rows[$excused->id]['excuse_request_exists']);
        $this->assertSame(1, $rows->where('excuse_request_exists', false)->count());
    }
}
