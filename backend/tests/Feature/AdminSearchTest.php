<?php

namespace Tests\Feature;

use App\Models\Semester;
use App\Models\TimeSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class AdminSearchTest extends TestCase
{
    use RefreshDatabase, BuildsSchoolData;

    public function test_attendance_search_matches_student_name(): void
    {
        $cs = $this->makeClassSubject();
        $this->makeAttendance($this->makeUser('student', ['name' => 'Sokha Chan']), $cs);
        $this->makeAttendance($this->makeUser('student', ['name' => 'Dara Kim']), $cs);

        $this->actingAs($this->makeUser('admin'))
            ->get('/admin/attendance?filter[search]=Sokha')
            ->assertInertia(fn (Assert $page) => $page
                ->has('attendance.data', 1)
                ->where('attendance.data.0.student.name', 'Sokha Chan'));
    }

    public function test_semester_search(): void
    {
        Semester::create(['name' => 'Semester 1', 'academic_year' => '2025-2026', 'start_date' => '2025-09-01', 'end_date' => '2026-01-31']);
        Semester::create(['name' => 'Semester 2', 'academic_year' => '2024-2025', 'start_date' => '2025-02-01', 'end_date' => '2025-06-30']);

        $this->actingAs($this->makeUser('admin'))
            ->get('/admin/semesters?filter[search]=2024')
            ->assertInertia(fn (Assert $page) => $page->has('semesters.data', 1));
    }

    public function test_time_slot_search(): void
    {
        $this->makeTimeSlot();
        TimeSlot::create(['name' => 'Evening 1', 'start_time' => '17:30', 'end_time' => '19:00', 'type' => 'evening']);

        $this->actingAs($this->makeUser('admin'))
            ->get('/admin/time-slots?filter[search]=evening')
            ->assertInertia(fn (Assert $page) => $page->has('timeSlots.data', 1));
    }

    public function test_student_tracking_search(): void
    {
        $this->makeUser('student', ['name' => 'Sokha Chan']);
        $this->makeUser('student', ['name' => 'Dara Kim']);

        $this->actingAs($this->makeUser('admin'))
            ->get('/admin/student-tracking?filter[search]=Dara')
            ->assertOk();
    }
}
