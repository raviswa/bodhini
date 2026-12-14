<?php

namespace App\Policies;

use App\Models\AuthorisedPickup;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AuthorisedPickupPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('read parent');
    }

    public function create(User $user): bool
    {
        return $user->can('update parent');
    }

    public function update(User $user, AuthorisedPickup $pickup): bool
    {
        return $user->can('update parent') && $pickup->school_id === current_school_id();
    }

    public function delete(User $user, AuthorisedPickup $pickup): bool
    {
        return $user->can('update parent') && $pickup->school_id === current_school_id();
    }
}
