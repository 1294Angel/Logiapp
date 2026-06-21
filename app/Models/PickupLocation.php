<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PickupLocation extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'label', 'address', 'lat', 'lng', 'is_default'];

    protected function casts(): array
    {
        return [
            'lat'       => 'decimal:7',
            'lng'       => 'decimal:7',
            'is_default'=> 'boolean',
            'label'     => 'encrypted',
            'address'   => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PickupLocation $location) {
            if ($location->is_default) {
                static::where('user_id', $location->user_id)
                    ->where('id', '!=', $location->id ?? 0)
                    ->update(['is_default' => false]);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
