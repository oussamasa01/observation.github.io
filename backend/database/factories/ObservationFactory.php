<?php

namespace Database\Factories;

use App\Models\Observation;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Observation> */
class ObservationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'category' => fake()->randomElement(Observation::CATEGORIES),
            'description' => fake()->sentence(12),
            'teacher_name' => fake()->optional(0.5)->name(),
            'observation_date' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'created_by' => null,
        ];
    }

    public function forStudent(Student $student): static
    {
        return $this->state(fn () => ['student_id' => $student->id]);
    }

    public function onDate(string $date): static
    {
        return $this->state(fn () => ['observation_date' => $date]);
    }

    public function inCategory(string $category): static
    {
        return $this->state(fn () => ['category' => $category]);
    }
}
