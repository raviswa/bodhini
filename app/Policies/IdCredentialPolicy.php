<?php

namespace App\Policies;

use App\Models\IdCredential;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class IdCredentialPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('issue id cards') || $user->can('print id cards');
    }

    public function view(User $user, IdCredential $credential): bool
    {
        return $this->viewAny($user) && $credential->school_id === current_school_id();
    }

    public function create(User $user): bool
    {
        return $user->can('issue id cards');
    }

    public function print(User $user, IdCredential $credential): bool
    {
        return $user->can('print id cards') && $credential->school_id === current_school_id();
    }
}
