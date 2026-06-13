<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'number',
        'marque',
        'type',
        'pf',
        'date_circulation',
        'etat',
        'matricule',
        'prix_acquis',
        'affectation',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_circulation' => 'date',
            'prix_acquis' => 'decimal:2',
        ];
    }

    /**
     * Get the missions for the vehicle.
     */
    public function missions(): HasMany
    {
        return $this->hasMany(Mission::class);
    }
}
