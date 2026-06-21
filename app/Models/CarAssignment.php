<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarAssignment extends Model
{
    protected $fillable = [
        'show_id', 'driver_signup_id', 'passenger_signup_id',
        'pickup_location_id', 'pickup_status', 'sort_run_at',
    ];

    protected function casts(): array
    {
        return [
            'sort_run_at' => 'datetime',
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

    public function passengerSignup(): BelongsTo
    {
        return $this->belongsTo(ShowSignup::class, 'passenger_signup_id');
    }

    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(PickupLocation::class);
    }
}
