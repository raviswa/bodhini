<?php

namespace App\Policies;

use App\Models\ProgramFeeTemplate;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProgramFeeTemplatePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('read programme fee ledger') || $user->can('manage programme fee template');
    }

    public function create(User $user): bool
    {
        return $user->can('manage programme fee template');
    }

    public function update(User $user, ProgramFeeTemplate $template): bool
    {
        return $user->can('manage programme fee template') && $template->school_id === current_school_id();
    }
}