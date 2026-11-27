<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportTest extends TestCase
{
    public function test_import_endpoints_require_authentication(): void
    {
        $this->postJson('/api/imports/preview', [])->assertUnauthorized();
        $this->postJson('/api/imports/commit', [])->assertUnauthorized();
    }

    public function test_commit_creates_students_and_skips_duplicates(): void
    {
        $this->authenticate();

        $class = SchoolClass::factory()->create([
            'name' => '1AP-1',
            'level' => '1AP',
            'section' => '1',
            'school_year' => '2026/2027',
        ]);
        Student::factory()->create([
            'school_class_id' => $class->id,
            'first_name' => 'Mohammed Taha',
            'last_name' => 'ACHOUR',
        ]);

        $response = $this->postJson('/api/imports/commit', [
            'rows' => [
                [
                    'first_name' => 'SARA',
                    'last_name' => 'ABACHRI',
                    'student_number' => null,
                    'class_id' => null,
                    'class_name' => '1AP-1',
                    'school_year' => '2026/2027',
                ],
                [
                    'first_name' => 'sara',
                    'last_name' => 'abachri',
                    'student_number' => null,
                    'class_id' => null,
                    'class_name' => '1AP-1',
                    'school_year' => '2026/2027',
                ],
                [
                    'first_name' => 'Mohammed Taha',
                    'last_name' => 'ACHOUR',
                    'student_number' => null,
                    'class_id' => null,
                    'class_name' => '1AP-1',
                    'school_year' => '2026/2027',
                ],
                [
                    'first_name' => 'Nour Smahane',
                    'last_name' => 'ADEL',
                    'student_number' => 'S-500',
                    'class_id' => null,
                    'class_name' => '2AP-1',
                    'school_year' => '2026/2027',
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('created', 2)
            ->assertJsonPath('skipped', 2);

        $this->assertCount(2, $response->json('ids'));
        $this->assertDatabaseHas('students', ['first_name' => 'SARA', 'last_name' => 'ABACHRI']);
        $this->assertDatabaseHas('students', ['first_name' => 'Nour Smahane', 'student_number' => 'S-500']);
        $this->assertDatabaseHas('school_classes', ['name' => '2AP-1', 'school_year' => '2026/2027']);
        $this->assertEquals(3, Student::count());
    }

    public function test_preview_reads_a_real_pdf_and_flags_existing_students(): void
    {
        $this->authenticate();
        $path = storage_path('app/reference_lists/1AP-1.pdf');

        $this->assertFileExists($path, 'The reference class list must be available for import tests.');

        $this->post('/api/imports/preview', ['file' => $this->pdfUpload($path)])
            ->assertOk()
            ->assertJsonPath('school_year', '2026/2027')
            ->assertJsonPath('classes.0.name', '1AP-1')
            ->assertJsonPath('rows.0.full_name', 'SARA ABACHRI')
            ->assertJsonPath('total', 16)
            ->assertJsonPath('duplicates', 0)
            ->assertJsonPath('rows.0.selected', true);

        Student::factory()->create([
            'first_name' => 'SARA',
            'last_name' => 'ABACHRI',
        ]);

        $this->post('/api/imports/preview', ['file' => $this->pdfUpload($path)])
            ->assertOk()
            ->assertJsonPath('duplicates', 1)
            ->assertJsonPath('rows.0.duplicate', true)
            ->assertJsonPath('rows.0.selected', false);
    }

    public function test_preview_rejects_non_pdf_files(): void
    {
        $this->authenticate();

        $this->post('/api/imports/preview', [
            'file' => UploadedFile::fake()->create('eleves.txt', 10, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors(['file']);
    }

    private function pdfUpload(string $path): UploadedFile
    {
        return new UploadedFile($path, '1AP-1.pdf', 'application/pdf', null, true);
    }
}
