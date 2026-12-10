<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\ScheduleChange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class ScheduleChangeTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    public function test_teacher_cancels_class_students_notified_and_marking_blocked(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $slot = $this->makeTimeSlot();
        $date = now()->toDateString();

        Sanctum::actingAs($cs->teacher);
        $this->postJson('/api/teacher/schedule-changes', [
            'class_subject_id' => $cs->id, 'date' => $date, 'time_slot_id' => $slot->id, 'type' => 'cancelled', 'reason' => 'Conference',
        ])->assertCreated();

        $this->assertTrue(Notification::where('user_id', $student->id)->where('type', 'schedule_cancelled')->exists());

        $this->postJson('/api/teacher/attendance', [
            'class_subject_id' => $cs->id, 'date' => $date, 'time_slot_id' => $slot->id,
            'attendances' => [['student_id' => $student->id, 'status' => 'present']],
        ])->assertStatus(422);

        $this->postJson('/api/teacher/qr-sessions', [
            'class_subject_id' => $cs->id, 'date' => $date, 'time_slot_id' => $slot->id,
        ])->assertStatus(422);
    }

    public function test_teacher_cannot_change_another_teachers_class(): void
    {
        $cs = $this->makeClassSubject();
        Sanctum::actingAs($this->makeUser('teacher'));

        $this->postJson('/api/teacher/schedule-changes', [
            'class_subject_id' => $cs->id, 'date' => now()->toDateString(), 'type' => 'cancelled',
        ])->assertForbidden();
    }

    public function test_makeup_needs_time_slot_and_shows_on_student_dashboard(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $date = now()->addDays(2)->toDateString();

        Sanctum::actingAs($cs->teacher);
        $this->postJson('/api/teacher/schedule-changes', ['class_subject_id' => $cs->id, 'date' => $date, 'type' => 'makeup'])
            ->assertStatus(422)->assertJsonValidationErrors('time_slot_id');
        $this->postJson('/api/teacher/schedule-changes', [
            'class_subject_id' => $cs->id, 'date' => $date, 'type' => 'makeup', 'time_slot_id' => $this->makeTimeSlot()->id, 'room' => 'B-204',
        ])->assertCreated();

        Sanctum::actingAs($student);
        $this->getJson('/api/student/dashboard')->assertOk()->assertJsonPath('scheduleChanges.0.type', 'makeup');
    }

    public function test_admin_manages_changes(): void
    {
        $cs = $this->makeClassSubject();
        $this->actingAs($this->makeUser('admin'));

        $this->post('/admin/schedule-changes', [
            'class_subject_id' => $cs->id, 'date' => now()->addDay()->toDateString(), 'type' => 'cancelled',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/admin/schedule-changes')->assertOk();

        $change = ScheduleChange::first();
        $this->delete("/admin/schedule-changes/{$change->id}")->assertRedirect();
        $this->assertSame(0, ScheduleChange::count());
    }
}
