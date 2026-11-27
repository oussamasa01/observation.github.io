<?php

namespace Tests\Feature;

use App\Models\Observation;
use App\Models\SchoolClass;
use App\Models\Student;
use Tests\TestCase;

class StudentTest extends TestCase
{
    public function test_students_require_authentication(): void
    {
        $this->getJson('/api/students')->assertUnauthorized();
        $this->postJson('/api/students', [])->assertUnauthorized();
    }

    public function test_student_can_be_created_and_validated(): void
    {
        $user = $this->authenticate();
        $class = SchoolClass::factory()->create();

        $this->postJson('/api/students', [
            'school_class_id' => $class->id,
            'first_name' => 'Sara',
            'last_name' => 'ABACHRI',
            'student_number' => 'S-001',
            'date_of_birth' => '2018-04-12',
        ])->assertCreated()
            ->assertJsonPath('data.first_name', 'Sara')
            ->assertJsonPath('data.school_class_id', $class->id);

        $this->assertDatabaseHas('students', [
            'student_number' => 'S-001',
            'created_by' => $user->id,
        ]);

        $this->postJson('/api/students', [
            'last_name' => 'Sans prénom',
        ])->assertUnprocessable()->assertJsonValidationErrors(['first_name']);

        $this->postJson('/api/students', [
            'first_name' => 'Mohammed',
            'last_name' => 'ACHOUR',
            'student_number' => 'S-001',
        ])->assertUnprocessable()->assertJsonValidationErrors(['student_number']);
    }

    public function test_student_index_supports_search_class_and_unassigned_filters(): void
    {
        $this->authenticate();

        $firstClass = SchoolClass::factory()->create(['name' => '1AP-1']);
        $secondClass = SchoolClass::factory()->create(['name' => '1AP-2']);

        $sara = Student::factory()->create([
            'school_class_id' => $firstClass->id,
            'first_name' => 'Sara',
            'last_name' => 'ABACHRI',
        ]);
        $mohammed = Student::factory()->create([
            'school_class_id' => $secondClass->id,
            'first_name' => 'Mohammed Taha',
            'last_name' => 'ACHOUR',
        ]);
        $unassigned = Student::factory()->create([
            'school_class_id' => null,
            'first_name' => 'Nour Smahane',
            'last_name' => 'ADEL',
        ]);

        $this->getJson('/api/students?q=sara%20abachri')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sara->id);

        $this->getJson("/api/students?class_id={$firstClass->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sara->id);

        $this->getJson('/api/students?unassigned=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $unassigned->id);

        $this->getJson('/api/students')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->assertTrue($mohammed->exists);
    }

    public function test_student_show_reports_history_and_delete_removes_it(): void
    {
        $this->authenticate();

        $student = Student::factory()->create();
        $observation = Observation::factory()->forStudent($student)->create([
            'observation_date' => '2026-11-20',
        ]);

        $this->getJson("/api/students/{$student->id}")
            ->assertOk()
            ->assertJsonPath('data.observations_count', 1)
            ->assertJsonPath('data.last_observation_date', '2026-11-20');

        $this->deleteJson("/api/students/{$student->id}")
            ->assertOk()
            ->assertJsonPath('deleted_observations', 1);

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
        $this->assertDatabaseMissing('observations', ['id' => $observation->id]);
    }

    public function test_student_number_cannot_be_reassigned(): void
    {
        $this->authenticate();

        Student::factory()->create(['student_number' => 'S-100']);
        $other = Student::factory()->create(['student_number' => 'S-200']);

        $this->putJson("/api/students/{$other->id}", [
            'first_name' => $other->first_name,
            'last_name' => $other->last_name,
            'student_number' => 'S-100',
        ])->assertUnprocessable()->assertJsonValidationErrors(['student_number']);
    }
}
