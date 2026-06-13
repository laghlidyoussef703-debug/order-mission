<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mission extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'mission_number',
        'verification_token',
        'employee_id',
        'vehicle_id',
        'driver_id',
        'parent_mission_id',
        'full_name',
        'grade',
        'affectation',
        'destination',
        'transport_method',
        'transport_details',
        'mission_object',
        'document_date',
        'document_time',
        'return_datetime',
        'requisition_number',
        'observations',
        'persons_on_board',
        'return_date',
        'compte_depart',
        'compte_arrivee',
        'return_time',
        'validated_at',
        'status',
        'created_by',
        'group_reference',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'verification_token',
        'created_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'document_time' => 'datetime:H:i',
            'return_datetime' => 'datetime',
            'return_date' => 'date',
            'return_time' => 'datetime:H:i',
            'validated_at' => 'datetime',
        ];
    }

    /**
     * Get the user that created the mission.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the employee assigned to the mission.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Get the vehicle used for the mission.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    /**
     * Get the driver assigned to the mission.
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'driver_id');
    }

    /**
     * Get the parent mission (for driver sub-missions).
     */
    public function parentMission(): BelongsTo
    {
        return $this->belongsTo(Mission::class, 'parent_mission_id');
    }

    /**
     * Get the child missions linked to this mission.
     */
    public function childMissions(): HasMany
    {
        return $this->hasMany(Mission::class, 'parent_mission_id');
    }

    /**
     * Get other missions in the same group.
     */
    public function relatedMissions(): HasMany
    {
        return $this->hasMany(Mission::class, 'group_reference', 'group_reference');
    }
}
