<?php

namespace Tests\Feature;

use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class TokenAttendanceTest extends TestCase
{
    use RefreshDatabase, BuildsSchoolData;

    public function test_enrolled_student_is_marked_present_with_valid_token(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $this->travelTo(now()->setTime(8, 5)); // 5 minutes after the 08:00 slot starts
        $session = $this->makeSession($cs);

        Sanctum::actingAs($student);
        $this->postJson('/api/student/attend', ['token' => $session->token])->assertOk();

        $this->assertDatabaseHas('attendances', [
            'method' => 'qr',
            'student_id' => $student->id,
            'class_subject_id' => $cs->id,
            'status' => 'present',
        ]);
    }

    public function test_expired_token_is_rejected(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $session = $this->makeSession($cs, ['expires_at' => now()->subMinute()]);

        Sanctum::actingAs($student);
        $this->postJson('/api/student/attend', ['token' => $session->token])->assertNotFound();
        $this->assertSame(0, Attendance::count());
    }

    public function test_deactivated_token_is_rejected(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $session = $this->makeSession($cs, ['is_active' => false]);

        Sanctum::actingAs($student);
        $this->postJson('/api/student/attend', ['token' => $session->token])->assertNotFound();
    }

    public function test_student_not_enrolled_is_rejected(): void
    {
        $session = $this->makeSession($this->makeClassSubject());

        Sanctum::actingAs($this->makeUser('student'));
        $this->postJson('/api/student/attend', ['token' => $session->token])->assertForbidden();
        $this->assertSame(0, Attendance::count());
    }

    public function test_submitting_twice_keeps_one_record(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $session = $this->makeSession($cs);

        Sanctum::actingAs($student);
        $this->postJson('/api/student/attend', ['token' => $session->token])->assertOk();
        $this->postJson('/api/student/attend', ['token' => $session->token])->assertStatus(409);

        $this->assertSame(1, Attendance::count());
    }

    public function test_token_guessing_is_rate_limited(): void
    {
        Sanctum::actingAs($this->makeUser('student'));

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/student/attend', ['token' => 'WRONG'.$i]);
        }

        $this->postJson('/api/student/attend', ['token' => 'WRONG'])->assertStatus(429);
    }
}
