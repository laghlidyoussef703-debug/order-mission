<?php

namespace Database\Seeders;

use App\Models\MissionOption;
use Illuminate\Database\Seeder;

class MissionOptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $options = [
            // Grades
            ['type' => 'grade', 'name' => 'Adjoint technique'],
            ['type' => 'grade', 'name' => 'Administrateur'],

            // Affectations
            ['type' => 'affectation', 'name' => 'CRH'],
            ['type' => 'affectation', 'name' => 'Parc communal'],

            // Destinations
            ['type' => 'destination', 'name' => 'Fès'],
            ['type' => 'destination', 'name' => 'Rabat'],
            ['type' => 'destination', 'name' => 'Casablanca'],

            // Transport methods
            ['type' => 'transport_method', 'name' => 'Opel J246652'],
            ['type' => 'transport_method', 'name' => 'Opel J246655'],
            ['type' => 'transport_method', 'name' => 'Propre moyen'],

            // Mission objects (keep existing)
            ['type' => 'mission_object', 'name' => 'Réunion administrative'],
            ['type' => 'mission_object', 'name' => 'Formation'],
            ['type' => 'mission_object', 'name' => 'Suivi de dossier'],
        ];

        foreach ($options as $option) {
            MissionOption::firstOrCreate(
                ['type' => $option['type'], 'name' => $option['name']],
                ['is_active' => true]
            );
        }
    }
}
