<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@ecole.ma'],
            [
                'name' => 'Administration',
                'password' => Hash::make('admin12345'),
                'role' => 'admin',
            ]
        );

        foreach ([
            'school_name' => 'AL BADIL ATTARBAOUI',
            'school_subtitle' => 'Maternelle-Primaire',
            'academic_year' => '2026/2027',
            'primary_color' => '#4F46E5',
        ] as $key => $value) {
            Setting::set($key, $value);
        }
    }
}
