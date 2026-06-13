<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Mission;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MissionBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'email' => 'admin@order-mission.test',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_admin_can_login(): void
    {
        $response = $this->post('/api/login', [
            'email' => 'admin@order-mission.test',
            'password' => 'password',
        ]);

        $response->assertOk();
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_admin_cannot_login_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'admin@order-mission.test',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422);
        $this->assertGuest();
    }

    public function test_authenticated_admin_can_create_mission_with_single_participant(): void
    {
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();

        $payload = [
            'destination' => 'Rabat',
            'document_date' => '2026-04-29',
            'driver_type' => 'self',
            'participants' => [
                [
                    'employee_id' => $employee->id,
                    'mission_object' => 'Réunion officielle',
                ],
            ],
        ];

        $response = $this->postJson('/api/missions', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Missions créées avec succès.')
            ->assertJsonPath('missions.0.status', 'valid')
            ->assertJsonPath('missions.0.destination', 'Rabat')
            ->assertJsonPath('missions.0.employee_id', $employee->id)
            ->assertJsonPath('missions.0.full_name', $employee->full_name)
            ->assertJsonStructure([
                'group_reference',
                'missions' => [
                    '*' => [
                        'mission_number',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('missions', [
            'destination' => 'Rabat',
            'status' => 'valid',
            'created_by' => $this->user->id,
            'employee_id' => $employee->id,
        ]);
    }

    public function test_authenticated_admin_can_create_mission_with_multiple_participants(): void
    {
        $this->actingAs($this->user);

        $employee1 = Employee::factory()->create();
        $employee2 = Employee::factory()->create();
        $vehicle = Vehicle::factory()->create();

        $payload = [
            'destination' => 'Fès',
            'vehicle_id' => $vehicle->id,
            'document_date' => '2026-05-10',
            'document_time' => '09:00',
            'driver_type' => 'self',
            'requisition_number' => 'REQ-123',
            'compte_depart' => '10000',
            'compte_arrivee' => '10200',
            'observations' => 'Observation test',
            'participants' => [
                [
                    'employee_id' => $employee1->id,
                    'mission_object' => 'Inspection',
                ],
                [
                    'employee_id' => $employee2->id,
                    'mission_object' => 'Réunion',
                ],
            ],
        ];

        $response = $this->postJson('/api/missions', $payload);

        $response->assertStatus(201)
            ->assertJsonCount(2, 'missions')
            ->assertJsonPath('missions.0.destination', 'Fès')
            ->assertJsonPath('missions.1.destination', 'Fès')
            ->assertJsonPath('missions.0.vehicle_id', $vehicle->id)
            ->assertJsonPath('missions.1.vehicle_id', $vehicle->id);

        $groupReference = $response->json('group_reference');
        $this->assertNotNull($groupReference);
        $this->assertStringStartsWith('GRP-', $groupReference);

        $this->assertDatabaseCount('missions', 2);
        $this->assertDatabaseHas('missions', [
            'employee_id' => $employee1->id,
            'group_reference' => $groupReference,
        ]);
        $this->assertDatabaseHas('missions', [
            'employee_id' => $employee2->id,
            'group_reference' => $groupReference,
        ]);
    }

    public function test_automatic_chauffeur_mission_is_created_when_not_in_participants(): void
    {
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();
        $chauffeur = Employee::factory()->create();
        $vehicle = Vehicle::factory()->create();

        $payload = [
            'destination' => 'Marrakech',
            'vehicle_id' => $vehicle->id,
            'document_date' => '2026-05-15',
            'driver_type' => 'chauffeur',
            'driver_id' => $chauffeur->id,
            'participants' => [
                [
                    'employee_id' => $employee->id,
                    'mission_object' => 'Mission principale',
                ],
            ],
        ];

        $response = $this->postJson('/api/missions', $payload);

        $response->assertStatus(201)
            ->assertJsonCount(1, 'missions')
            ->assertJsonPath('missions.0.employee_id', $employee->id)
            ->assertJsonPath('chauffeur_mission.employee_id', $chauffeur->id)
            ->assertJsonPath('chauffeur_mission.mission_object', 'Conduite du véhicule')
            ->assertJsonPath('chauffeur_mission.driver_id', $chauffeur->id);

        $groupReference = $response->json('group_reference');
        $this->assertDatabaseCount('missions', 2);
        $this->assertDatabaseHas('missions', [
            'employee_id' => $chauffeur->id,
            'group_reference' => $groupReference,
            'mission_object' => 'Conduite du véhicule',
        ]);
    }

    public function test_chauffeur_in_participants_does_not_create_duplicate_mission(): void
    {
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();
        $chauffeur = Employee::factory()->create();
        $vehicle = Vehicle::factory()->create();

        $payload = [
            'destination' => 'Marrakech',
            'vehicle_id' => $vehicle->id,
            'document_date' => '2026-05-15',
            'driver_type' => 'chauffeur',
            'driver_id' => $chauffeur->id,
            'participants' => [
                [
                    'employee_id' => $employee->id,
                    'mission_object' => 'Mission principale',
                ],
                [
                    'employee_id' => $chauffeur->id,
                    'mission_object' => '',
                ],
            ],
        ];

        $response = $this->postJson('/api/missions', $payload);

        $response->assertStatus(201)
            ->assertJsonCount(2, 'missions');

        $groupReference = $response->json('group_reference');
        $this->assertDatabaseCount('missions', 2);

        $chauffeurMission = $response->json('chauffeur_mission');
        $this->assertNotNull($chauffeurMission);
        $this->assertEquals($chauffeur->id, $chauffeurMission['employee_id']);
        $this->assertEquals('Conduite du véhicule', $chauffeurMission['mission_object']);

        $missions = $response->json('missions');
        $driverMission = collect($missions)->firstWhere('employee_id', $chauffeur->id);
        $this->assertNotNull($driverMission);
        $this->assertEquals($chauffeur->id, $driverMission['driver_id']);
    }

    public function test_chauffeur_in_participants_keeps_existing_mission_object(): void
    {
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();
        $chauffeur = Employee::factory()->create();

        $payload = [
            'destination' => 'Marrakech',
            'document_date' => '2026-05-15',
            'driver_type' => 'chauffeur',
            'driver_id' => $chauffeur->id,
            'participants' => [
                [
                    'employee_id' => $employee->id,
                    'mission_object' => 'Mission principale',
                ],
                [
                    'employee_id' => $chauffeur->id,
                    'mission_object' => 'Supervision technique',
                ],
            ],
        ];

        $response = $this->postJson('/api/missions', $payload);

        $response->assertStatus(201)
            ->assertJsonCount(2, 'missions')
            ->assertJsonPath('chauffeur_mission.mission_object', 'Supervision technique');
    }

    public function test_custom_chauffeur_mission_object_is_used_when_auto_created(): void
    {
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();
        $chauffeur = Employee::factory()->create();

        $payload = [
            'destination' => 'Marrakech',
            'document_date' => '2026-05-15',
            'driver_type' => 'chauffeur',
            'driver_id' => $chauffeur->id,
            'chauffeur_mission_object' => 'Transport officiel',
            'participants' => [
                [
                    'employee_id' => $employee->id,
                    'mission_object' => 'Mission principale',
                ],
            ],
        ];

        $response = $this->postJson('/api/missions', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('chauffeur_mission.mission_object', 'Transport officiel');
    }

    public function test_mission_number_is_generated_automatically(): void
    {
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();

        $response = $this->postJson('/api/missions', [
            'destination' => 'Rabat',
            'document_date' => '2026-04-29',
            'driver_type' => 'self',
            'participants' => [
                [
                    'employee_id' => $employee->id,
                    'mission_object' => 'Official meeting',
                ],
            ],
        ]);

        $response->assertStatus(201);
        $missionNumber = $response->json('missions.0.mission_number');
        $this->assertNotEmpty($missionNumber);
        $this->assertMatchesRegularExpression('/^\d{2}\/\d{2}\/\d{4}$/', $missionNumber);
    }

    public function test_user_cannot_manually_send_mission_number(): void
    {
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();

        $response = $this->postJson('/api/missions', [
            'destination' => 'Rabat',
            'document_date' => '2026-04-29',
            'driver_type' => 'self',
            'mission_number' => 'CUSTOM-123',
            'participants' => [
                [
                    'employee_id' => $employee->id,
                ],
            ],
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseMissing('missions', [
            'mission_number' => 'CUSTOM-123',
        ]);
    }

    public function test_user_cannot_manually_send_verification_token(): void
    {
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();

        $response = $this->postJson('/api/missions', [
            'destination' => 'Rabat',
            'document_date' => '2026-04-29',
            'driver_type' => 'self',
            'verification_token' => 'custom-token',
            'participants' => [
                [
                    'employee_id' => $employee->id,
                ],
            ],
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseMissing('missions', [
            'verification_token' => 'custom-token',
        ]);
    }

    public function test_user_cannot_manually_send_status(): void
    {
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();

        $response = $this->postJson('/api/missions', [
            'destination' => 'Rabat',
            'document_date' => '2026-04-29',
            'driver_type' => 'self',
            'status' => 'cancelled',
            'participants' => [
                [
                    'employee_id' => $employee->id,
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('missions.0.status', 'valid');
    }

    public function test_user_cannot_manually_send_created_by(): void
    {
        $otherUser = User::factory()->create();
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();

        $response = $this->postJson('/api/missions', [
            'destination' => 'Rabat',
            'document_date' => '2026-04-29',
            'driver_type' => 'self',
            'created_by' => $otherUser->id,
            'participants' => [
                [
                    'employee_id' => $employee->id,
                ],
            ],
        ]);

        $response->assertStatus(201);

        $createdMissionId = $response->json('missions.0.id');
        $this->assertDatabaseHas('missions', [
            'id' => $createdMissionId,
            'created_by' => $this->user->id,
        ]);
    }

    public function test_authenticated_admin_can_list_missions(): void
    {
        $this->actingAs($this->user);
        Mission::factory()->count(3)->create(['created_by' => $this->user->id]);

        $response = $this->getJson('/api/missions');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_guest_cannot_list_missions(): void
    {
        $response = $this->getJson('/api/missions');

        $response->assertStatus(401);
    }

    public function test_authenticated_admin_can_show_mission(): void
    {
        $this->actingAs($this->user);
        $mission = Mission::factory()->create(['created_by' => $this->user->id]);

        $response = $this->getJson("/api/missions/{$mission->id}");

        $response->assertStatus(200)
            ->assertJsonPath('id', $mission->id)
            ->assertJsonPath('full_name', $mission->full_name);
    }

    public function test_authenticated_admin_can_show_mission_with_related_missions(): void
    {
        $this->actingAs($this->user);

        $groupReference = 'GRP-20260510-ABC123';

        $mission1 = Mission::factory()->create([
            'created_by' => $this->user->id,
            'group_reference' => $groupReference,
        ]);

        $mission2 = Mission::factory()->create([
            'created_by' => $this->user->id,
            'group_reference' => $groupReference,
        ]);

        $response = $this->getJson("/api/missions/{$mission1->id}");

        $response->assertStatus(200)
            ->assertJsonPath('group_reference', $groupReference)
            ->assertJsonCount(1, 'related_missions')
            ->assertJsonPath('related_missions.0.id', $mission2->id);
    }

    public function test_authenticated_admin_can_delete_mission(): void
    {
        $this->actingAs($this->user);
        $mission = Mission::factory()->create(['created_by' => $this->user->id]);

        $response = $this->deleteJson("/api/missions/{$mission->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('missions', ['id' => $mission->id]);
    }

    public function test_authenticated_admin_can_cancel_mission(): void
    {
        $this->actingAs($this->user);
        $mission = Mission::factory()->create([
            'created_by' => $this->user->id,
            'status' => 'valid',
        ]);

        $response = $this->patchJson("/api/missions/{$mission->id}/cancel");

        $response->assertStatus(200)
            ->assertJsonPath('mission.status', 'cancelled');

        $this->assertDatabaseHas('missions', [
            'id' => $mission->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_public_can_verify_valid_mission(): void
    {
        $mission = Mission::factory()->create([
            'mission_number' => '01/11/2026',
            'verification_token' => 'abc12345',
            'status' => 'valid',
        ]);

        $response = $this->getJson("/api/verify/01-11-2026/{$mission->verification_token}");

        $response->assertStatus(200)
            ->assertJsonPath('valid', true)
            ->assertJsonPath('mission.mission_number', '01/11/2026')
            ->assertJsonPath('mission.status', 'valid');
    }

    public function test_public_can_verify_cancelled_mission(): void
    {
        $mission = Mission::factory()->create([
            'mission_number' => '02/11/2026',
            'verification_token' => 'xyz98765',
            'status' => 'cancelled',
        ]);

        $response = $this->getJson("/api/verify/02-11-2026/{$mission->verification_token}");

        $response->assertStatus(200)
            ->assertJsonPath('valid', false)
            ->assertJsonPath('mission.status', 'cancelled');
    }

    public function test_public_cannot_verify_with_invalid_token(): void
    {
        $mission = Mission::factory()->create([
            'mission_number' => '03/11/2026',
            'verification_token' => 'validtoken',
        ]);

        $response = $this->getJson("/api/verify/03-11-2026/invalidtoken");

        $response->assertStatus(404)
            ->assertJsonPath('valid', false);
    }

    public function test_validation_requires_destination(): void
    {
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();

        $response = $this->postJson('/api/missions', [
            'document_date' => '2026-04-29',
            'driver_type' => 'self',
            'participants' => [
                [
                    'employee_id' => $employee->id,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['destination']);
    }

    public function test_validation_requires_driver_id_when_chauffeur(): void
    {
        $this->actingAs($this->user);

        $employee = Employee::factory()->create();

        $response = $this->postJson('/api/missions', [
            'destination' => 'Rabat',
            'document_date' => '2026-04-29',
            'driver_type' => 'chauffeur',
            'participants' => [
                [
                    'employee_id' => $employee->id,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['driver_id']);
    }

    public function test_validation_requires_at_least_one_participant(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson('/api/missions', [
            'destination' => 'Rabat',
            'document_date' => '2026-04-29',
            'driver_type' => 'self',
            'participants' => [],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['participants']);
    }
}
