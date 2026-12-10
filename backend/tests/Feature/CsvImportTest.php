<?php

namespace Tests\Feature;

use App\Models\ClassStudent;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class CsvImportTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('import.csv', "\xEF\xBB\xBF" . $content);
    }

    public function test_users_import_creates_updates_and_reports_errors(): void
    {
        Course::create(['name' => 'Computer Science', 'code' => 'CS']);
        $existing = $this->makeUser('student', ['email' => 'old@example.com', 'phone' => '111']);

        $file = $this->csv(implode("\n", [
            'role,name,name_km,email,phone,course_code,batch',
            'student,Sok Dara,សុខ ដារ៉ា,dara@example.com,012,CS,2025',
            'student,Old Name,,old@example.com,,,',     // update; blank phone keeps 111
            'student,,,broken@example.com,,,',          // missing name
            'robot,Bad Role,,bad@example.com,,,',
        ]));

        $this->actingAs($this->makeUser('admin'))
            ->post('/admin/import', ['type' => 'users', 'file' => $file])
            ->assertRedirect()
            ->assertSessionHas('importResult', fn ($r) => $r['created'] === 1 && $r['updated'] === 1 && $r['skipped'] === 2
                && $r['errors'][0]['row'] === 4);

        $dara = User::where('email', 'dara@example.com')->first();
        $this->assertSame('សុខ ដារ៉ា', $dara->name_km);
        $this->assertSame('CS', $dara->course->code);
        $this->assertTrue(\Hash::check('12345678', $dara->password));
        $this->assertSame('Old Name', $existing->fresh()->name);
        $this->assertSame('111', $existing->fresh()->phone);
    }

    public function test_check_only_saves_nothing(): void
    {
        $file = $this->csv("role,name,email\nteacher,New Teacher,new@example.com\n");

        $this->actingAs($this->makeUser('admin'))
            ->post('/admin/import', ['type' => 'users', 'file' => $file, 'dry_run' => true])
            ->assertSessionHas('importResult', fn ($r) => $r['dry_run'] && $r['created'] === 1);

        $this->assertFalse(User::where('email', 'new@example.com')->exists());
    }

    public function test_enrollment_import_by_email_and_class_id(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student', ['id_number' => 'STU-9']);

        $file = $this->csv("student,class,status\nSTU-9,{$cs->school_class_id},\nnobody@example.com,{$cs->school_class_id},\n");

        $this->actingAs($this->makeUser('admin'))
            ->post('/admin/import', ['type' => 'enrollments', 'file' => $file])
            ->assertSessionHas('importResult', fn ($r) => $r['created'] === 1 && $r['skipped'] === 1);

        $this->assertTrue(ClassStudent::where('student_id', $student->id)->where('status', 'active')->exists());
    }

    public function test_template_download(): void
    {
        $response = $this->actingAs($this->makeUser('admin'))->get('/admin/import/template/users');
        $response->assertOk();
        $this->assertStringContainsString('role,name,name_km', $response->streamedContent());
    }
}
