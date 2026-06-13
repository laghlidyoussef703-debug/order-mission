<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numberBetween(1, 9999),
            'marque' => fake()->randomElement(['Peugeot', 'Renault', 'Ford', 'Toyota', 'Mercedes']),
            'type' => fake()->randomElement(['Citadine', '4x4', 'Camionnette', 'Utilitaire']),
            'pf' => fake()->numberBetween(4, 20),
            'date_circulation' => fake()->date(),
            'etat' => fake()->randomElement(['Bon', 'En réparation', 'Hors service']),
            'matricule' => fake()->unique()->regexify('[0-9]{1,5}-[A-Z]{1,2}-[0-9]{1,2}'),
            'prix_acquis' => fake()->randomFloat(2, 50000, 500000),
            'affectation' => fake()->company(),
        ];
    }
}
