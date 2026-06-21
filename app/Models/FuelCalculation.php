<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuelCalculation extends Model
{
    protected $fillable = [
        'show_id', 'driver_signup_id', 'total_distance_miles',
        'total_cost_gbp', 'cost_per_person_gbp', 'occupant_count',
        'fuel_price_per_litre', 'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'total_distance_miles' => 'decimal:2',
            'total_cost_gbp' => 'decimal:2',
            'cost_per_person_gbp' => 'decimal:2',
            'fuel_price_per_litre' => 'decimal:3',
            'calculated_at' => 'datetime',
        ];
    }

    public function show(): BelongsTo
    {
        return $this->belongsTo(Show::class);
    }

    public function driverSignup(): BelongsTo
    {
        return $this->belongsTo(ShowSignup::class, 'driver_signup_id');
    }

    public function passengerShares(): HasMany
    {
        return $this->hasMany(PassengerFuelShare::class);
    }
}
