<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Show extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'location_name', 'location_address', 'lat', 'lng',
        'start_date', 'end_date', 'max_attendees', 'public_from',
        'auto_enrol_groups', 'is_active', 'sort_days_before', 'reminder_days_before',
    ];

    protected function casts(): array
    {
        return [
            'start_date'          => 'date',
            'end_date'            => 'date',
            'public_from'         => 'datetime',
            'auto_enrol_groups'   => 'boolean',
            'is_active'           => 'boolean',
            'location_name'       => 'encrypted',
            'location_address'    => 'encrypted',
            'sort_days_before'    => 'integer',
            'reminder_days_before'=> 'integer',
        ];
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'show_groups')
            ->withPivot(['enrolled_at', 'enrolled_by'])
            ->using(ShowGroup::class);
    }

    public function showGroups(): HasMany
    {
        return $this->hasMany(ShowGroup::class);
    }

    public function signups(): HasMany
    {
        return $this->hasMany(ShowSignup::class);
    }

    public function carAssignments(): HasMany
    {
        return $this->hasMany(CarAssignment::class);
    }

    public function fuelCalculations(): HasMany
    {
        return $this->hasMany(FuelCalculation::class);
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('public_from', '<=', now())->where('is_active', true);
    }

    public function scopeVisibleToGroup(Builder $query, Group $group): Builder
    {
        return $query->whereHas('groups', fn ($q) => $q->where('groups.id', $group->id))
            ->where(function ($q) use ($group) {
                $q->where('public_from', '<=', now())
                  ->orWhereHas('showGroups', fn ($sg) => $sg->where('group_id', $group->id)->whereNotNull('enrolled_at'));
            });
    }

    public function scopeVisibleToMember(Builder $query, User $user): Builder
    {
        return $query->where('public_from', '<=', now())
            ->where('is_active', true)
            ->whereHas('showGroups', fn ($q) => $q->where('group_id', $user->group_id)->whereNotNull('enrolled_at'));
    }

    public function isEnrolled(int $groupId): bool
    {
        return $this->showGroups->where('group_id', $groupId)->whereNotNull('enrolled_at')->isNotEmpty();
    }

    public function statusLabel(): string
    {
        if ($this->trashed()) {
            return 'Archived';
        }
        if (! $this->is_active) {
            return 'Inactive';
        }
        if ($this->public_from > now()) {
            return 'Draft';
        }

        return 'Live';
    }
}
