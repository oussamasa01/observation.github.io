<?php

namespace Tests\Feature;

use App\Models\Observation;
use App\Models\SchoolClass;
use App\Models\Student;
use Tests\TestCase;

class ObservationTest extends TestCase
{
    public function test_observations_require_authentication(): void
    {
        $this->getJson('/api/observations')->assertUnauthorized();
        $this->postJson('/api/observations', [])->assertUnauthorized();
    }

    public function test_observation_can_be_created_updated_and_deleted(): void
    {
        $user = $this->authenticate();
        $student = Student::factory()->create();
        $date = now()->toDateString();

        $created = $this->postJson('/api/observations', [
            'student_id' => $student->id,
            'category' => 'Participation',
            'description' => 'Participe activement aux discussions.',
            'teacher_name' => 'Mme Dupont',
            'observation_date' => $date,
        ])->assertCreated()->assertJsonPath('data.category', 'Participation');

        $observationId = $created->json('data.id');

        $this->assertDatabaseHas('observations', [
            'id' => $observationId,
            'student_id' => $student->id,
            'created_by' => $user->id,
        ]);

        $this->putJson("/api/observations/{$observationId}", [
            'student_id' => $student->id,
            'category' => 'Progrès',
            'description' => 'Progrès nets en lecture.',
            'teacher_name' => null,
            'observation_date' => $date,
        ])->assertOk()->assertJsonPath('data.category', 'Progrès');

        $this->deleteJson("/api/observations/{$observationId}")
            ->assertOk()
            ->assertJsonPath('message', 'Observation supprimée.');

        $this->assertDatabaseMissing('observations', ['id' => $observationId]);
    }

    public function test_observation_validation_rules_are_enforced(): void
    {
        $this->authenticate();

        $this->postJson('/api/observations', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_id', 'category', 'description', 'observation_date']);

        $student = Student::factory()->create();

        $this->postJson('/api/observations', [
            'student_id' => $student->id,
            'category' => 'Catégorie inventée',
            'description' => 'ab',
            'observation_date' => now()->addDay()->toDateString(),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['category', 'description', 'observation_date']);
    }

    public function test_observation_index_filters_by_student_class_category_date_and_text(): void
    {
        $this->authenticate();

        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create(['school_class_id' => $class->id]);
        $otherStudent = Student::factory()->create();

        $late = Observation::factory()->forStudent($student)->create([
            'category' => 'Retard',
            'description' => 'Est arrivé en retard.',
            'observation_date' => '2026-11-20',
        ]);
        $progress = Observation::factory()->forStudent($student)->create([
            'category' => 'Progrès',
            'description' => 'Travail encourageant.',
            'observation_date' => '2026-11-25',
        ]);
        $otherLate = Observation::factory()->forStudent($otherStudent)->create([
            'category' => 'Retard',
            'description' => 'Retard non justifié.',
            'observation_date' => '2026-11-21',
        ]);

        $this->getJson("/api/observations?student_id={$student->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/observations?class_id={$class->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/observations?category=Retard')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/observations?from=2026-11-21&to=2026-11-25')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/observations?q=retard')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $otherLate->id);

        $this->getJson('/api/observations?q=encourageant')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $progress->id);
    }

    public function test_student_observations_endpoint_filters_and_counts(): void
    {
        $this->authenticate();

        $student = Student::factory()->create();
        Observation::factory()->forStudent($student)->inCategory('Absence')->onDate('2026-11-10')->create();
        Observation::factory()->forStudent($student)->inCategory('Progrès')->onDate('2026-11-24')->create();

        $this->getJson("/api/students/{$student->id}/observations")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('total', 2);

        $this->getJson("/api/students/{$student->id}/observations?category=Progrès&from=2026-11-20")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category', 'Progrès');
    }

    public function test_observation_history_follows_student_after_class_change(): void
    {
        $this->authenticate();

        $oldClass = SchoolClass::factory()->create(['name' => '4AP-1']);
        $newClass = SchoolClass::factory()->create(['name' => '5AP-1']);
        $student = Student::factory()->create(['school_class_id' => $oldClass->id]);
        $observation = Observation::factory()->forStudent($student)->create();

        $this->putJson("/api/students/{$student->id}", [
            'school_class_id' => $newClass->id,
            'first_name' => $student->first_name,
            'last_name' => $student->last_name,
        ])->assertOk()->assertJsonPath('data.school_class_id', $newClass->id);

        $this->assertDatabaseHas('observations', [
            'id' => $observation->id,
            'student_id' => $student->id,
        ]);

        $this->getJson("/api/observations?class_id={$newClass->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/observations?class_id={$oldClass->id}")
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
