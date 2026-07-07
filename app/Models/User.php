<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\BlindIndex;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, HasRoles;

    protected $fillable = [
        'name', 'username', 'email', 'password', 'group_id', 'region_id',
        'willing_to_drive', 'car_seats', 'mpg', 'is_active', 'must_change_password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at'   => 'datetime',
            'password'            => 'hashed',
            'willing_to_drive'    => 'boolean',
            'is_active'           => 'boolean',
            'must_change_password'=> 'boolean',
            'mpg'                 => 'decimal:2',
            'car_seats'           => 'integer',
            'name'                => 'encrypted',
            'erased_at'           => 'datetime',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value !== null ? Crypt::decryptString($value) : null,
            set: fn ($value) => $value !== null
                ? ['email' => Crypt::encryptString($value), 'email_hash' => BlindIndex::make($value)]
                : ['email' => null, 'email_hash' => null],
        );
    }

    protected function username(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value !== null ? Crypt::decryptString($value) : null,
            set: fn ($value) => $value !== null
                ? ['username' => Crypt::encryptString($value), 'username_hash' => BlindIndex::make($value)]
                : ['username' => null, 'username_hash' => null],
        );
    }

    /**
     * Return the blind-index hash so that password_reset_tokens.email
     * never stores the real address.
     */
    public function getEmailForPasswordReset(): string
    {
        return $this->email_hash ?? '';
    }

    public function isWarden(): bool
    {
        return $this->region_id !== null && $this->hasRole('admin') && ! $this->hasRole('super-admin');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function pickupLocations(): HasMany
    {
        return $this->hasMany(PickupLocation::class);
    }

    public function showSignups(): HasMany
    {
        return $this->hasMany(ShowSignup::class);
    }

    /**
     * SECURITY: only expose this relationship in admin/driver context.
     * A user must never be able to query who has blocked them.
     * Do NOT add a reverse relationship (passenger side) on this model.
     */
    public function blockedPassengers(): HasMany
    {
        return $this->hasMany(BlockedPassenger::class, 'driver_id');
    }
}
