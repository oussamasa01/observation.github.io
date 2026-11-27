<?php

namespace Tests\Feature;

use App\Models\Observation;
use App\Models\SchoolClass;
use App\Models\Student;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_dashboard_requires_authentication(): void
    {
        $this->getJson('/api/dashboard')->assertUnauthorized();
    }

    public function test_dashboard_returns_real_statistics(): void
    {
        $this->authenticate();

        $firstClass = SchoolClass::factory()->create(['name' => '1AP-1']);
        $secondClass = SchoolClass::factory()->create(['name' => '6AP-1']);
        $students = Student::factory()->count(3)->create([
            'school_class_id' => $firstClass->id,
        ]);
        Student::factory()->create(['school_class_id' => $secondClass->id]);

        Observation::factory()->forStudent($students[0])->inCategory('Retard')->onDate(now()->subDays(2)->toDateString())->create();
        Observation::factory()->forStudent($students[0])->inCategory('Retard')->onDate(now()->subDays(4)->toDateString())->create();
        Observation::factory()->forStudent($students[1])->inCategory('Progrès')->onDate(now()->subDays(10)->toDateString())->create();
        Observation::factory()->forStudent($students[2])->inCategory('Participation')->onDate(now()->subDays(80)->toDateString())->create();

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.students', 4)
            ->assertJsonPath('stats.classes', 2)
            ->assertJsonPath('stats.observations', 4)
            ->assertJsonPath('stats.recent_observations', 3)
            ->assertJsonCount(6, 'monthly')
            ->assertJsonCount(3, 'by_category')
            ->assertJsonPath('by_category.0.category', 'Retard')
            ->assertJsonPath('by_category.0.total', 2)
            ->assertJsonCount(4, 'recent_observations')
            ->assertJsonPath('top_classes.0.id', $firstClass->id)
            ->assertJsonPath('top_classes.0.students_count', 3);
    }

    public function test_dashboard_handles_an_empty_database(): void
    {
        $this->authenticate();

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.students', 0)
            ->assertJsonPath('stats.observations', 0)
            ->assertJsonCount(0, 'by_category')
            ->assertJsonCount(6, 'monthly')
            ->assertJsonCount(0, 'recent_observations');
    }
}
