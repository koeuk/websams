<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceAlert;
use App\Models\Notification;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class AttendanceAlertTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    private function record($student, $cs, string $status, int $daysAgo): void
    {
        Attendance::create([
            'class_subject_id' => $cs->id, 'student_id' => $student->id,
            'date' => now()->subDays($daysAgo)->toDateString(), 'time_slot_id' => $this->makeTimeSlot()->id,
            'status' => $status, 'recorded_by' => $cs->teacher_id,
        ]);
    }

    public function test_dropping_below_minimum_alerts_student_teacher_and_admin_once(): void
    {
        $admin = $this->makeUser('admin');
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);

        foreach (['present', 'absent', 'absent'] as $i => $status) {
            $this->record($student, $cs, $status, 10 - $i); // 1/3 = 33%
        }

        $this->assertSame('at_risk', AttendanceAlert::first()->level);
        $this->assertSame(1, Notification::where('user_id', $student->id)->where('type', 'attendance_at_risk')->count());
        $this->assertTrue(Notification::where('user_id', $cs->teacher_id)->where('type', 'attendance_at_risk')->exists());
        $this->assertTrue(Notification::where('user_id', $admin->id)->where('type', 'attendance_at_risk')->exists());

        // Another absence at the same level: no repeat alert
        $this->record($student, $cs, 'absent', 5);
        $this->assertSame(1, Notification::where('user_id', $student->id)->count());
    }

    public function test_no_alert_before_minimum_sessions(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $this->record($student, $cs, 'absent', 1);

        $this->assertSame(0, Notification::count());
    }

    public function test_warning_level_only_notifies_student_and_teacher(): void
    {
        $admin = $this->makeUser('admin');
        Setting::set('min_attendance_percent', '70');
        Setting::set('warning_percent', '90');
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);

        foreach (['present', 'present', 'present', 'absent', 'present'] as $i => $status) {
            $this->record($student, $cs, $status, 10 - $i); // ends at 4/5 = 80%
        }

        $this->assertTrue(Notification::where('user_id', $student->id)->where('type', 'attendance_warning')->exists());
        $this->assertTrue(Notification::where('user_id', $cs->teacher_id)->where('type', 'attendance_warning')->exists());
        $this->assertFalse(Notification::where('user_id', $admin->id)->exists());
    }

    public function test_alerts_can_be_turned_off(): void
    {
        Setting::set('attendance_alerts_enabled', '0');
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        foreach (range(1, 4) as $d) {
            $this->record($student, $cs, 'absent', $d);
        }

        $this->assertSame(0, Notification::count());
    }

    public function test_daily_sweep_command(): void
    {
        $this->artisan('attendance:check-alerts')->assertSuccessful();
    }
}
