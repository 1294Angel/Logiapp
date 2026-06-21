<?php

namespace App\Policies;

use App\Models\User;

class GroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view groups');
    }

    public function create(User $user): bool
    {
        return $user->can('create groups');
    }

    public function update(User $user): bool
    {
        return $user->can('edit groups');
    }

    public function delete(User $user): bool
    {
        return $user->can('delete groups');
    }
}
