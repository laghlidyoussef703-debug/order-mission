<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'cin' => fake()->unique()->numerify('??######'),
            'ppr' => fake()->unique()->numerify('########'),
            'grade' => fake()->randomElement(['Ingénieur', 'Technicien', 'Administrateur', 'Directeur']),
            'affectation' => fake()->company(),
            'fonction' => fake()->randomElement(['Chauffeur', 'Comptable', 'Responsable', 'Agent']),
        ];
    }
}
