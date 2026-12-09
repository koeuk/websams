<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceStatus;
use App\Support\AttendanceRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class AttendanceStatusTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    public function test_excused_does_not_lower_the_rate(): void
    {
        $records = [['status' => 'present'], ['status' => 'absent'], ['status' => 'excused'], ['status' => 'excused']];

        $summary = AttendanceRate::summarize($records);

        $this->assertSame(4, $summary['total']);
        $this->assertSame(2, $summary['counted']);
        $this->assertSame(50, $summary['rate']);
    }

    public function test_custom_status_with_half_weight(): void
    {
        AttendanceStatus::create(['code' => 'early_leave', 'name' => ['en' => 'Early leave'], 'color' => 'orange', 'weight' => 0.5, 'counts_in_total' => true]);

        $this->assertSame(75, AttendanceRate::rate([['status' => 'present'], ['status' => 'early_leave']]));
        $this->assertContains('early_leave', AttendanceStatus::activeCodes());
    }

    public function test_teacher_can_record_a_custom_status_but_not_an_inactive_one(): void
    {
        AttendanceStatus::create(['code' => 'early_leave', 'name' => ['en' => 'Early leave'], 'weight' => 0.5]);
        AttendanceStatus::create(['code' => 'old', 'name' => ['en' => 'Old'], 'is_active' => false]);
        $teacher = $this->makeUser('teacher');
        $cs = $this->makeClassSubject($teacher);
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $slot = $this->makeTimeSlot();
        $payload = fn ($status) => [
            'class_subject_id' => $cs->id, 'date' => now()->toDateString(), 'time_slot_id' => $slot->id,
            'attendances' => [['student_id' => $student->id, 'status' => $status]],
        ];

        Sanctum::actingAs($teacher);
        $this->postJson('/api/teacher/attendance', $payload('old'))->assertStatus(422);
        $this->postJson('/api/teacher/attendance', $payload('early_leave'))->assertOk();
        $this->assertSame('early_leave', Attendance::first()->status);
    }

    public function test_core_status_cannot_be_deleted_or_renamed(): void
    {
        $admin = $this->makeUser('admin');
        $present = AttendanceStatus::where('code', 'present')->first();

        $this->actingAs($admin)->delete("/admin/attendance-statuses/{$present->id}")->assertSessionHas('error');
        $this->actingAs($admin)->put("/admin/attendance-statuses/{$present->id}", [
            'code' => 'here', 'name' => ['en' => 'Here'], 'color' => 'emerald', 'weight' => 1, 'counts_in_total' => true, 'is_active' => false,
        ])->assertRedirect();

        $present->refresh();
        $this->assertSame('present', $present->code);
        $this->assertTrue($present->is_active);
        $this->assertSame('Here', $present->name);
    }

    public function test_status_in_use_cannot_be_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $custom = AttendanceStatus::create(['code' => 'field_trip', 'name' => ['en' => 'Field trip'], 'weight' => 1]);
        $this->makeAttendance($this->makeUser('student'), $this->makeClassSubject())->update(['status' => 'field_trip']);

        $this->actingAs($admin)->delete("/admin/attendance-statuses/{$custom->id}")->assertSessionHas('error');
        $this->assertNotNull($custom->fresh());
    }
}
