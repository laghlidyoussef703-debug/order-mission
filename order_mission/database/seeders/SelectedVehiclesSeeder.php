<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class SelectedVehiclesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vehicles = [
            ['number' => '1',  'type' => 'MINI BUS',       'matricule' => 'J225115', 'affectation' => 'POLICE ADMINISTRATIVE'],
            ['number' => '2',  'type' => 'MINI BUS',       'matricule' => 'J238592', 'affectation' => 'SERVICE TRAVAUX ET ENVIRONNEMENT'],
            ['number' => '3',  'type' => 'AMBULANCE',      'matricule' => 'J238593', 'affectation' => 'BCH'],
            ['number' => '4',  'type' => 'AMBULANCE',      'matricule' => 'J238594', 'affectation' => 'BCH'],
            ['number' => '5',  'type' => 'PIK UP',         'matricule' => 'J203056', 'affectation' => 'SERVICE TRAVAUX ET ENVIRONNEMENT'],
            ['number' => '6', 'type' => 'PIK UP',         'matricule' => 'J203057', 'affectation' => 'SERVICE TRAVAUX ET ENVIRONNEMENT'],
            ['number' => '7', 'type' => 'PIK UP',         'matricule' => 'J246648', 'affectation' => 'SERVICE TRAVAUX ET ENVIRONNEMENT'],
            ['number' => '8', 'type' => 'PIK UP',         'matricule' => 'J246649', 'affectation' => 'SERVICE TRAVAUX ET ENVIRONNEMENT'],
            ['number' => '9', 'type' => 'BERLINGO',       'matricule' => 'J177661', 'affectation' => 'SERVICE DES AFFAIRES CULTURELS ET SOCIALES'],
            ['number' => '10', 'type' => 'BERLINGO',       'matricule' => 'J203058', 'affectation' => 'SERVICE TECHNIQUE'],
            ['number' => '11', 'type' => 'BERLINGO',       'matricule' => 'J203059', 'affectation' => 'SERVICE TRAVAUX ET ENVIRONNEMENT'],
            ['number' => '12', 'type' => 'BERLINGO',       'matricule' => 'J207028', 'affectation' => 'DIRECTION GENERALE DES SERVICES'],
            ['number' => '13', 'type' => 'BERLINGO',       'matricule' => 'J207029', 'affectation' => 'SERVICE TRAVAUX ET ENVIRONNEMENT'],
            ['number' => '14', 'type' => 'DACIA',          'matricule' => 'J206525', 'affectation' => 'SERVICE TRAVAUX ET ENVIRONNEMENT'],
            ['number' => '15', 'type' => 'MEGANE',         'matricule' => 'J248063', 'affectation' => 'PRESIDENT DU CONSEIL'],
            ['number' => '16', 'type' => 'CITROEN NEMO',   'matricule' => 'J192037', 'affectation' => 'SERVICE TRAVAUX ET ENVIRONNEMENT'],
            ['number' => '17', 'type' => 'CITROEN NEMO',   'matricule' => 'J192038', 'affectation' => 'BCH'],
            ['number' => '18', 'type' => 'OPEL',           'matricule' => 'J246650', 'affectation' => 'SERVICE RESSOURCES FINANCIERES'],
            ['number' => '19', 'type' => 'OPEL',           'matricule' => 'J246651', 'affectation' => 'SERVICE TECHNIQUE'],
            ['number' => '20', 'type' => 'OPEL',           'matricule' => 'J246652', 'affectation' => 'SERVICE RESSOURCES HUMAINES'],
            ['number' => '21', 'type' => 'OPEL',           'matricule' => 'J246653', 'affectation' => 'SERVICE URBANISME'],
            ['number' => '22', 'type' => 'OPEL',           'matricule' => 'J246654', 'affectation' => 'SERVICE TRAVAUX ET ENVIRONNEMENT'],
            ['number' => '23', 'type' => 'OPEL',           'matricule' => 'J246655', 'affectation' => 'SERVICE AFFAIRES JURIDIQUES ET ADMINISTRATIVES'],
        ];

        foreach ($vehicles as $vehicle) {
            Vehicle::updateOrCreate(
                ['matricule' => $vehicle['matricule']],
                [
                    'number' => $vehicle['number'],
                    'type' => $vehicle['type'],
                    'marque' => $vehicle['type'],
                    'matricule' => $vehicle['matricule'],
                    'affectation' => $vehicle['affectation'],
                    'etat' => 'Opérationnel',
                    'pf' => null,
                    'date_circulation' => null,
                    'prix_acquis' => null,
                ]
            );
        }
    }
}
