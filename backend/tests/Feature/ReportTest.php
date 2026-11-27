<?php

namespace Tests\Feature;

use App\Models\Observation;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use Tests\TestCase;

class ReportTest extends TestCase
{
    public function test_reports_require_authentication(): void
    {
        $this->get('/api/reports/observations')->assertUnauthorized();
    }

    public function test_student_report_returns_a_pdf_with_escaped_content(): void
    {
        $this->authenticate();
        Setting::set('school_name', '<script>alert(1)</script>');

        $student = Student::factory()->create([
            'first_name' => 'Sara',
            'last_name' => 'ABACHRI',
        ]);
        Observation::factory()->forStudent($student)->create([
            'description' => '<script>alert(2)</script>',
        ]);

        $response = $this->get("/api/reports/student/{$student->id}")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF', $content);
        $this->assertStringNotContainsString('<script>', $content);
        $this->assertStringContainsString('rapport-sara-abachri', $response->headers->get('Content-Disposition') ?? '');
    }

    public function test_class_and_period_reports_return_pdfs(): void
    {
        $this->authenticate();

        $class = SchoolClass::factory()->create(['name' => '2AP-1']);
        $student = Student::factory()->create(['school_class_id' => $class->id]);
        Observation::factory()->forStudent($student)->inCategory('Retard')->onDate('2026-11-20')->create();

        $this->get("/api/reports/class/{$class->id}")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get('/api/reports/observations?from=2026-11-01&to=2026-11-30&category=Retard&class_id='.$class->id)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get('/api/reports/observations?class_id=999999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['class_id']);
    }
}
