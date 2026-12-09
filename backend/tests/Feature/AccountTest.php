<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase, BuildsSchoolData;

    private function tokenFor($user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    public function test_student_can_update_contact_info_and_photo(): void
    {
        Storage::fake('public');
        $student = $this->makeUser('student', ['name' => 'Original Name']);

        $this->withHeaders($this->tokenFor($student))->post('/api/student/profile', [
            'phone' => '012345678',
            'address' => 'Phnom Penh',
            'name' => 'Hacked Name',
            'profile_photo' => UploadedFile::fake()->image('me.jpg'),
        ], ['Accept' => 'application/json'])->assertOk();

        $student->refresh();
        $this->assertSame('012345678', $student->phone);
        $this->assertSame('Original Name', $student->name, 'name must stay admin-managed');
        Storage::disk('public')->assertExists($student->profile_photo);
    }

    public function test_teacher_can_change_password_and_other_devices_are_logged_out(): void
    {
        $teacher = $this->makeUser('teacher');
        $other = $teacher->createToken('other-device');
        $headers = $this->tokenFor($teacher);

        $this->withHeaders($headers)->putJson('/api/teacher/password', [
            'current_password' => 'password',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertOk();

        $this->assertTrue(Hash::check('newpass123', $teacher->fresh()->password));
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $other->accessToken->id]);
        $this->assertSame(1, $teacher->tokens()->count());
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $student = $this->makeUser('student');

        $this->withHeaders($this->tokenFor($student))->putJson('/api/student/password', [
            'current_password' => 'nope',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertStatus(422)->assertJsonValidationErrors('current_password');
    }
}
