<?php

namespace App\Policies;

use App\Models\IdCardTemplate;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class IdCardTemplatePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('print id cards') || $user->can('issue id cards');
    }

    public function view(User $user, IdCardTemplate $template): bool
    {
        return $this->viewAny($user) && $template->school_id === current_school_id();
    }

    public function create(User $user): bool
    {
        return $user->can('print id cards');
    }

    public function update(User $user, IdCardTemplate $template): bool
    {
        return $user->can('print id cards') && $template->school_id === current_school_id();
    }
}
