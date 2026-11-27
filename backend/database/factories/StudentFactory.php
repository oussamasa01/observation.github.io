<?php

namespace Database\Factories;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Student> */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_class_id' => SchoolClass::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'student_number' => null,
            'date_of_birth' => null,
            'notes' => null,
        ];
    }
}
