<?php

namespace Database\Factories;

use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SchoolClass> */
class SchoolClassFactory extends Factory
{
    public function definition(): array
    {
        $level = fake()->randomElement(['1AP', '2AP', '3AP', '4AP', '5AP', '6AP']);

        return [
            'name' => fake()->unique()->bothify("{$level}-#"),
            'level' => $level,
            'section' => '1',
            'school_year' => '2026/2027',
            'notes' => null,
        ];
    }
}
