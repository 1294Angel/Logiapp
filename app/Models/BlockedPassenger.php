<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * This model and its data must never be exposed to the passenger.
 * All queries involving this model must be scoped to admin or driver context only.
 */
class BlockedPassenger extends Model
{
    public $timestamps = false;

    protected $fillable = ['driver_id', 'passenger_id'];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function passenger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'passenger_id');
    }
}
