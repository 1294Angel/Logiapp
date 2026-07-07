<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ShowSignup extends Model
{
    use HasFactory;
    protected $fillable = [
        'show_id', 'user_id', 'role', 'pickup_location_id',
        'needs_tent_space', 'tent_spaces_available', 'status', 'needs_re_sort',
        'car_seats_override', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'needs_tent_space'   => 'boolean',
            'needs_re_sort'      => 'boolean',
            'car_seats_override' => 'integer',
            'notes'              => 'encrypted',
        ];
    }

    public function show(): BelongsTo
    {
        return $this->belongsTo(Show::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(PickupLocation::class);
    }

    public function passengerAssignments(): HasMany
    {
        return $this->hasMany(CarAssignment::class, 'driver_signup_id');
    }

    public function carAssignment(): HasOne
    {
        return $this->hasOne(CarAssignment::class, 'passenger_signup_id');
    }

    public function fuelCalculation(): HasOne
    {
        return $this->hasOne(FuelCalculation::class, 'driver_signup_id');
    }

    public function tentSpaceOffer(): HasOne
    {
        return $this->hasOne(TentSpaceOffer::class, 'offering_signup_id');
    }
}
