<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassengerFuelShare extends Model
{
    protected $fillable = ['fuel_calculation_id', 'passenger_signup_id', 'share_gbp', 'detour_miles', 'is_weighted'];

    protected function casts(): array
    {
        return [
            'share_gbp'    => 'decimal:2',
            'detour_miles' => 'decimal:2',
            'is_weighted'  => 'boolean',
        ];
    }

    public function fuelCalculation(): BelongsTo
    {
        return $this->belongsTo(FuelCalculation::class);
    }

    public function passengerSignup(): BelongsTo
    {
        return $this->belongsTo(ShowSignup::class, 'passenger_signup_id');
    }
}
