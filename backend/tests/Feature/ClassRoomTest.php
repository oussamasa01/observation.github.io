<?php

namespace Tests\Feature;

use App\Models\Observation;
use App\Models\SchoolClass;
use App\Models\Student;
use Tests\TestCase;

class ClassRoomTest extends TestCase
{
    public function test_class_requires_authentication(): void
    {
        $this->getJson('/api/classes')->assertUnauthorized();
        $this->postJson('/api/classes', [])->assertUnauthorized();
    }

    public function test_classes_can_be_created_listed_and_updated(): void
    {
        $this->authenticate();

        $this->postJson('/api/classes', [
            'name' => '1AP-1',
            'level' => '1AP',
            'section' => '1',
            'school_year' => '2026/2027',
            'notes' => 'Classe importée',
        ])->assertCreated()->assertJsonPath('data.name', '1AP-1');

        $this->getJson('/api/classes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', '1AP-1')
            ->assertJsonPath('data.0.students_count', 0)
            ->assertJsonPath('data.0.observations_count', 0);

        $class = SchoolClass::firstOrFail();

        $this->putJson("/api/classes/{$class->id}", [
            'name' => '1AP-2',
            'level' => '1AP',
            'section' => '2',
            'school_year' => '2026/2027',
        ])->assertOk()->assertJsonPath('data.name', '1AP-2');

        $this->assertDatabaseHas('school_classes', ['id' => $class->id, 'name' => '1AP-2']);
    }

    public function test_class_name_must_be_unique_per_school_year(): void
    {
        $this->authenticate();

        SchoolClass::factory()->create([
            'name' => '2AP-1',
            'school_year' => '2026/2027',
        ]);

        $this->postJson('/api/classes', [
            'name' => '2AP-1',
            'school_year' => '2026/2027',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $this->postJson('/api/classes', ['school_year' => '2026/2027'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_deleting_a_class_detaches_students_but_preserves_history(): void
    {
        $this->authenticate();

        $class = SchoolClass::factory()->create(['name' => '3AP-1']);
        $student = Student::factory()->create(['school_class_id' => $class->id]);
        $observation = Observation::factory()->forStudent($student)->create();

        $this->deleteJson("/api/classes/{$class->id}")
            ->assertOk()
            ->assertJsonPath('detached_students', 1);

        $this->assertDatabaseMissing('school_classes', ['id' => $class->id]);
        $this->assertDatabaseHas('students', ['id' => $student->id, 'school_class_id' => null]);
        $this->assertDatabaseHas('observations', ['id' => $observation->id, 'student_id' => $student->id]);
    }

    public function test_class_students_include_observation_counts(): void
    {
        $this->authenticate();

        $class = SchoolClass::factory()->create();
        $busy = Student::factory()->create([
            'school_class_id' => $class->id,
            'last_name' => 'Alpha',
            'first_name' => 'Sara',
        ]);
        $quiet = Student::factory()->create([
            'school_class_id' => $class->id,
            'last_name' => 'Zebra',
            'first_name' => 'Mohammed',
        ]);
        Observation::factory()->forStudent($busy)->create();

        $this->getJson("/api/classes/{$class->id}/students")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $busy->id)
            ->assertJsonPath('data.0.observations_count', 1)
            ->assertJsonPath('data.1.id', $quiet->id)
            ->assertJsonPath('data.1.observations_count', 0);
    }
}
