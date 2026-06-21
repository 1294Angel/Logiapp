<?php

namespace App\Policies;

use App\Models\Show;
use App\Models\ShowSignup;
use App\Models\User;

class ShowSignupPolicy
{
    public function create(User $user, Show $show): bool
    {
        if (! $user->group_id) {
            return false;
        }

        // Show must be public and active
        if ($show->public_from > now() || ! $show->is_active) {
            return false;
        }

        // Group must be enrolled
        $enrolled = $show->showGroups()
            ->where('group_id', $user->group_id)
            ->whereNotNull('enrolled_at')
            ->exists();

        if (! $enrolled) {
            return false;
        }

        // Not already signed up
        return ! $show->signups()->where('user_id', $user->id)->exists();
    }

    public function delete(User $user, ShowSignup $signup): bool
    {
        if ($user->id !== $signup->user_id) {
            return false;
        }

        // Locked 1 week before the show
        return $signup->show->start_date->isAfter(now()->addWeek());
    }
}
