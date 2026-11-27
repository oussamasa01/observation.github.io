<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\PdfStudentParser;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoImportTest extends TestCase
{
    public function test_real_pdf_photos_are_matched_to_the_correct_students(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $user = $this->authenticate();

        $pdf = storage_path('app/reference_lists/1AP-1.pdf');
        $parsed = app(PdfStudentParser::class)->parse($pdf);

        $class = SchoolClass::create([
            'name' => '1AP-1',
            'level' => '1AP',
            'section' => '1',
            'school_year' => '2026/2027',
        ]);

        foreach ($parsed['students'] as $row) {
            Student::create([
                'school_class_id' => $class->id,
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'created_by' => $user->id,
            ]);
        }

        $this->assertSame(0, Artisan::call('students:import-photos', ['--file' => $pdf]));

        $report = json_decode(Storage::disk('local')->get('photo-import-report.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(16, $report['summary']['extracted']);
        $this->assertSame(16, $report['summary']['matched_by_position']);
        $this->assertSame(16, $report['summary']['associated']);
        $this->assertSame(16, $report['summary']['verified']);
        $this->assertSame(0, $report['summary']['manual_review']);
        $this->assertSame(0, $report['summary']['missing']);

        foreach ($report['associations'] as $association) {
            $this->assertEqualsWithDelta(11.01, $association['position_offset']['x'], 0.01);
            $this->assertEqualsWithDelta(52.68, $association['position_offset']['y'], 0.01);
        }

        $student = Student::query()
            ->where('first_name', 'SARA')
            ->where('last_name', 'ABACHRI')
            ->firstOrFail();

        $this->assertSame('students/1ap-1/'.$student->id.'.jpg', $student->photo_path);
        $this->assertSame('/storage/'.$student->photo_path, $student->photo_url);
        Storage::disk('public')->assertExists($student->photo_path);

        $image = getimagesize(Storage::disk('public')->path($student->photo_path));
        $this->assertIsArray($image);
        $this->assertGreaterThan(100, $image[0]);
        $this->assertGreaterThan(100, $image[1]);

        $this->getJson('/api/students?q=abachri')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.photo_url', '/storage/'.$student->photo_path);
    }
}
