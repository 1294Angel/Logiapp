<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $viewer): bool
    {
        return $viewer->can('view users');
    }

    public function view(User $viewer, User $target): bool
    {
        if (! $viewer->can('view users')) {
            return false;
        }

        if ($viewer->hasRole('group-admin') && ! $viewer->hasRole(['super-admin', 'admin'])) {
            return $viewer->group_id === $target->group_id;
        }

        return true;
    }

    public function create(User $viewer): bool
    {
        return $viewer->can('create users');
    }

    public function update(User $viewer, User $target): bool
    {
        if ($viewer->can('edit users')) {
            return true;
        }

        return $viewer->can('edit own group users')
            && $viewer->group_id !== null
            && $viewer->group_id === $target->group_id;
    }

    public function delete(User $viewer, User $target): bool
    {
        return $viewer->can('delete users');
    }
}
