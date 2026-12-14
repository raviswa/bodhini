<?php

namespace App\Policies;

use App\Models\StudentFeeLedgerEntry;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class StudentFeeLedgerEntryPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('read programme fee ledger');
    }

    public function view(User $user, StudentFeeLedgerEntry $entry): bool
    {
        return $user->can('read programme fee ledger') && $entry->school_id === current_school_id();
    }
}
