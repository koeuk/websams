<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\Setting;
use App\Support\AttendanceRate;
use App\Support\AttendanceRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class HolidayRulesTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    public function test_teacher_cannot_mark_or_open_session_on_holiday(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $date = now()->toDateString();
        Holiday::create(['name' => 'Break', 'start_date' => $date, 'end_date' => $date, 'type' => 'school']);

        Sanctum::actingAs($cs->teacher);
        $this->postJson('/api/teacher/attendance', [
            'class_subject_id' => $cs->id, 'date' => $date, 'time_slot_id' => $this->makeTimeSlot()->id,
            'attendances' => [['student_id' => $student->id, 'status' => 'present']],
        ])->assertStatus(422);

        $this->postJson('/api/teacher/qr-sessions', [
            'class_subject_id' => $cs->id, 'date' => $date, 'time_slot_id' => $this->makeTimeSlot()->id,
        ])->assertStatus(422);
    }

    public function test_lates_per_absence_lowers_rate(): void
    {
        $records = collect(['present', 'late', 'late', 'present'])->map(fn ($s) => (object) ['status' => $s]);
        $this->assertSame(100, (int) AttendanceRate::rate($records));

        Setting::set('lates_per_absence', '2');
        $this->assertSame(75, (int) AttendanceRate::rate($records));
    }

    public function test_standing_uses_settings(): void
    {
        Setting::set('min_attendance_percent', '70');
        Setting::set('warning_percent', '80');
        $this->assertSame('good', AttendanceRules::standing(90));
        $this->assertSame('warning', AttendanceRules::standing(75));
        $this->assertFalse(AttendanceRules::eligible(65));
    }

    public function test_admin_can_manage_holidays(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->post('/admin/holidays', ['name' => 'Water Festival', 'start_date' => '2026-11-04', 'end_date' => '2026-11-06', 'type' => 'public'])
            ->assertRedirect();
        $this->assertNotNull(Holiday::covering('2026-11-05'));
    }
}
