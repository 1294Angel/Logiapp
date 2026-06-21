<?php

namespace App\Policies;

use App\Models\PickupLocation;
use App\Models\User;

class PickupLocationPolicy
{
    public function update(User $user, PickupLocation $location): bool
    {
        return $user->id === $location->user_id;
    }

    public function delete(User $user, PickupLocation $location): bool
    {
        return $user->id === $location->user_id;
    }
}
