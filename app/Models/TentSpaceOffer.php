<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TentSpaceOffer extends Model
{
    protected $fillable = [
        'show_id', 'offering_signup_id', 'recipient_signup_id',
        'spaces_offered', 'spaces_taken', 'status',
    ];

    public function show(): BelongsTo
    {
        return $this->belongsTo(Show::class);
    }

    public function offeringSignup(): BelongsTo
    {
        return $this->belongsTo(ShowSignup::class, 'offering_signup_id');
    }

    public function recipientSignup(): BelongsTo
    {
        return $this->belongsTo(ShowSignup::class, 'recipient_signup_id');
    }

    public function spacesRemaining(): int
    {
        return max(0, $this->spaces_offered - $this->spaces_taken);
    }
}
