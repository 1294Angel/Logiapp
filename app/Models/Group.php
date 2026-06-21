<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Group extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'slug', 'description', 'is_active', 'region_id', 'reeve_user_id', 'group_head_user_id'];

    protected static function booted(): void
    {
        static::creating(function (Group $group) {
            if (empty($group->slug)) {
                $group->slug = Str::slug($group->name);
            }
        });
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function reeve(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reeve_user_id');
    }

    public function groupHead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'group_head_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function showGroups(): HasMany
    {
        return $this->hasMany(ShowGroup::class);
    }

    public function shows(): BelongsToMany
    {
        return $this->belongsToMany(Show::class, 'show_groups')
            ->withPivot(['enrolled_at', 'enrolled_by'])
            ->using(ShowGroup::class);
    }
}
