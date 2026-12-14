<?php

namespace App\Policies;

use App\Models\StudentFeeReceipt;
use App\Models\User;
use App\Services\ParentApi\GuardianChildAccess;

class StudentFeeReceiptPolicy
{
    public function view(User $user, StudentFeeReceipt $receipt): bool
    {
        if ($user->currentAccessToken()?->can('parent-api')) {
            return app(GuardianChildAccess::class)
                ->guardianCanViewEnrollment($user, $receipt->studentRecord);
        }

        return $user->can('read programme fee ledger')
            && (int) $receipt->school_id === current_school_id();
    }
}
