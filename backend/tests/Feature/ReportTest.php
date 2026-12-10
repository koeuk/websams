<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsSchoolData;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use BuildsSchoolData, RefreshDatabase;

    private function seedRecords(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student', ['id_number' => 'STU-1']);
        $this->enroll($student, $cs);
        $this->makeAttendance($student, $cs, 'absent');
    }

    public function test_report_includes_eligibility_and_patterns(): void
    {
        $this->seedRecords();
        $from = now()->subDay()->toDateString();
        $to = now()->addDay()->toDateString();

        $this->actingAs($this->makeUser('admin'))
            ->get("/admin/reports/generate?filter[date_from]={$from}&filter[date_to]={$to}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('eligibility.0.eligible', false)
                ->where('eligibility.0.id_number', 'STU-1')
                ->has('patterns.weekday', 1)
                ->has('patterns.monthly', 1));
    }

    public function test_report_exports_csv_and_pdf(): void
    {
        $this->seedRecords();
        $this->actingAs($this->makeUser('admin'));
        $query = 'filter[date_from]=' . now()->subDay()->toDateString() . '&filter[date_to]=' . now()->addDay()->toDateString();

        $csv = $this->get("/admin/reports/export?format=csv&{$query}");
        $csv->assertOk();
        $this->assertStringContainsString('Exam eligibility', $csv->streamedContent());

        $this->get("/admin/reports/export?format=pdf&{$query}")
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_teacher_analytics_lists_students_needing_attention(): void
    {
        $cs = $this->makeClassSubject();
        $student = $this->makeUser('student');
        $this->enroll($student, $cs);
        $this->makeAttendance($student, $cs, 'absent');

        \Laravel\Sanctum\Sanctum::actingAs($cs->teacher);
        $this->getJson('/api/teacher/analytics')
            ->assertOk()
            ->assertJsonPath('classes.0.standings.at_risk', 1)
            ->assertJsonPath('classes.0.atRisk.0.id', $student->id)
            ->assertJsonCount(8, 'classes.0.trend');
    }
}
