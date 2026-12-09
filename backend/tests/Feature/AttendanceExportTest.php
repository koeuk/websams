<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class AttendanceExportTest extends TestCase
{
    use RefreshDatabase, BuildsSchoolData;

    public function test_admin_can_export_csv_with_filters(): void
    {
        $cs = $this->makeClassSubject();
        $alice = $this->makeUser('student', ['name' => 'Alice Present']);
        $bob = $this->makeUser('student', ['name' => 'Bob Absent']);
        $this->makeAttendance($alice, $cs, 'present');
        $this->makeAttendance($bob, $cs, 'absent');

        $response = $this->actingAs($this->makeUser('admin'))
            ->get('/admin/attendance/export?format=csv&filter[status]=present')
            ->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Alice Present', $csv);
        $this->assertStringNotContainsString('Bob Absent', $csv);
    }

    public function test_admin_can_export_pdf(): void
    {
        $cs = $this->makeClassSubject();
        $this->makeAttendance($this->makeUser('student'), $cs);

        $this->actingAs($this->makeUser('admin'))
            ->get('/admin/attendance/export?format=pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_non_admin_cannot_export(): void
    {
        $this->actingAs($this->makeUser('teacher'))
            ->get('/admin/attendance/export?format=csv')
            ->assertForbidden();
    }
}
