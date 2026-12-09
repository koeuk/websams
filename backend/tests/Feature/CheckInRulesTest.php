<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class CheckInRulesTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    private function setUpStudent(array $session = []): array
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);

        return [$student, $this->makeSession($cs, $session), $cs];
    }

    public function test_check_in_after_threshold_is_late_with_minutes(): void
    {
        $this->travelTo(now()->setTime(8, 25));
        [$student, $session] = $this->setUpStudent(['late_after_minutes' => 15]);

        Sanctum::actingAs($student);
        $this->postJson('/api/student/attend', ['token' => $session->token])
            ->assertOk()->assertJson(['status' => 'late', 'minutes_late' => 25]);
    }

    public function test_global_late_threshold_setting_is_used(): void
    {
        Setting::set('late_threshold_minutes', '30');
        $this->travelTo(now()->setTime(8, 25));
        [$student, $session] = $this->setUpStudent();

        Sanctum::actingAs($student);
        $this->postJson('/api/student/attend', ['token' => $session->token])->assertJson(['status' => 'present']);
    }

    public function test_check_in_records_evidence(): void
    {
        $this->travelTo(now()->setTime(8, 0));
        [$student, $session] = $this->setUpStudent();

        Sanctum::actingAs($student);
        $this->withHeader('User-Agent', 'PHPUnit')->postJson('/api/student/attend', [
            'token' => $session->token, 'latitude' => 11.5564, 'longitude' => 104.9282, 'device_id' => 'dev-123',
        ])->assertOk();

        $a = Attendance::first();
        $this->assertSame('dev-123', $a->device_id);
        $this->assertSame($session->id, $a->qr_session_id);
        $this->assertNotNull($a->check_in_at);
        $this->assertEqualsWithDelta(11.5564, $a->latitude, 0.0001);
    }

    public function test_rotating_code_accepts_current_and_previous_but_not_old(): void
    {
        $this->travelTo(now()->setTime(8, 0, 0));
        [$student, $session] = $this->setUpStudent(['rotate_seconds' => 30, 'secret' => Str::random(40), 'token' => Str::random(48)]);
        $current = $session->codeAt();

        $this->travel(30)->seconds();          // one rotation later: previous code still OK
        Sanctum::actingAs($student);
        $this->postJson('/api/student/attend', ['token' => $current])->assertOk();
    }

    public function test_expired_rotating_code_is_rejected(): void
    {
        $this->travelTo(now()->setTime(8, 0, 0));
        [$student, $session] = $this->setUpStudent(['rotate_seconds' => 30, 'secret' => Str::random(40), 'token' => Str::random(48)]);
        $old = $session->codeAt();

        $this->travel(90)->seconds();          // three rotations later
        Sanctum::actingAs($student);
        $this->postJson('/api/student/attend', ['token' => $old])->assertNotFound();
        $this->assertSame(0, Attendance::count());
    }

    public function test_location_is_required_and_distance_enforced(): void
    {
        $this->travelTo(now()->setTime(8, 0));
        // Classroom at BELTEI, 100 m radius
        [$student, $session] = $this->setUpStudent(['latitude' => 11.5564, 'longitude' => 104.9282, 'radius_m' => 100]);
        Sanctum::actingAs($student);

        $this->postJson('/api/student/attend', ['token' => $session->token])
            ->assertStatus(422)->assertJson(['code' => 'location_required']);

        // ~1.1 km away
        $this->postJson('/api/student/attend', ['token' => $session->token, 'latitude' => 11.5664, 'longitude' => 104.9282])
            ->assertStatus(422)->assertJson(['code' => 'too_far']);

        // ~20 m away
        $this->postJson('/api/student/attend', ['token' => $session->token, 'latitude' => 11.5566, 'longitude' => 104.9282])
            ->assertOk();
    }

    public function test_teacher_cannot_change_locked_record_but_admin_can(): void
    {
        $teacher = $this->makeUser('teacher');
        $admin = $this->makeUser('admin');
        $cs = $this->makeClassSubject($teacher);
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $slot = $this->makeTimeSlot();
        $record = Attendance::create([
            'class_subject_id' => $cs->id, 'student_id' => $student->id, 'date' => now()->toDateString(),
            'time_slot_id' => $slot->id, 'status' => 'absent', 'recorded_by' => $teacher->id, 'locked_at' => now(),
        ]);

        Sanctum::actingAs($teacher);
        $this->postJson('/api/teacher/attendance', [
            'class_subject_id' => $cs->id, 'date' => now()->toDateString(), 'time_slot_id' => $slot->id,
            'attendances' => [['student_id' => $student->id, 'status' => 'present']],
        ])->assertOk()->assertJson(['locked' => 1]);
        $this->assertSame('absent', $record->fresh()->status);

        $this->actingAs($admin)->put("/admin/attendance/{$record->id}", [
            'class_subject_id' => $cs->id, 'student_id' => $student->id, 'date' => now()->toDateString(),
            'time_slot_id' => $slot->id, 'status' => 'excused', 'remarks' => null, 'locked' => false,
        ])->assertRedirect();
        $record->refresh();
        $this->assertSame('excused', $record->status);
        $this->assertSame($admin->id, $record->updated_by);
        $this->assertSame($teacher->id, $record->recorded_by); // original recorder is kept
        $this->assertNull($record->locked_at);
    }

    public function test_records_older_than_lock_days_are_locked(): void
    {
        Setting::set('attendance_lock_days', '7');
        $record = $this->makeAttendance($this->makeUser('student'), $this->makeClassSubject());

        $record->update(['date' => now()->subDays(3)->toDateString()]);
        $this->assertFalse($record->fresh()->isLocked());

        $record->update(['date' => now()->subDays(10)->toDateString()]);
        $this->assertTrue($record->fresh()->isLocked());
    }
}
