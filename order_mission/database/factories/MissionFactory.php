<?php

namespace Database\Factories;

use App\Models\Mission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MissionFactory extends Factory
{
    protected $model = Mission::class;

    public function definition(): array
    {
        return [
            'mission_number' => 'OM-' . now()->year . '-' . str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'verification_token' => fake()->unique()->regexify('[A-Za-z0-9]{8}'),
            'employee_id' => null,
            'vehicle_id' => null,
            'driver_id' => null,
            'parent_mission_id' => null,
            'full_name' => fake()->name(),
            'grade' => fake()->jobTitle(),
            'affectation' => fake()->company(),
            'destination' => fake()->city(),
            'transport_method' => fake()->randomElement(['Car', 'Train', 'Plane', 'Bus']),
            'transport_details' => null,
            'mission_object' => fake()->sentence(),
            'document_date' => fake()->date(),
            'document_time' => null,
            'return_datetime' => null,
            'requisition_number' => null,
            'observations' => null,
            'persons_on_board' => null,
            'return_date' => null,
            'compte_depart' => null,
            'compte_arrivee' => null,
            'status' => fake()->randomElement(['valid', 'cancelled']),
            'created_by' => User::factory(),
        ];
    }
}
