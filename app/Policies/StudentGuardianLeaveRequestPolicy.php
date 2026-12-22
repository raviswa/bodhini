<?php

namespace App\Policies;

use App\Models\StudentGuardianLeaveRequest;
use App\Models\User;

class StudentGuardianLeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage guardian leave') || $user->can('take attendance');
    }

    public function view(User $user, StudentGuardianLeaveRequest $leave): bool
    {
        if ((int) $leave->school_id !== (int) current_school_id()) {
            return false;
        }

        if ($user->can('manage guardian leave')) {
            return true;
        }

        return (int) $leave->assigned_teacher_id === (int) $user->id;
    }

    public function decide(User $user, StudentGuardianLeaveRequest $leave): bool
    {
        return $this->view($user, $leave);
    }
}
