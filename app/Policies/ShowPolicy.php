<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\Show;
use App\Models\User;

class ShowPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view shows');
    }

    public function view(User $user, Show $show): bool
    {
        return $user->can('view shows');
    }

    public function create(User $user): bool
    {
        return $user->can('create shows');
    }

    public function update(User $user, Show $show): bool
    {
        return $user->can('edit shows');
    }

    public function delete(User $user, Show $show): bool
    {
        return $user->can('delete shows');
    }

    public function manageGroups(User $user, Show $show): bool
    {
        return $user->can('manage show groups');
    }

    public function enrolGroup(User $user, Show $show, Group $group): bool
    {
        if (! $user->can('enrol group in show')) {
            return false;
        }

        // Group admins can only enrol their own group
        if ($user->hasRole('group-admin')) {
            return $user->group_id === $group->id;
        }

        return true;
    }
}
