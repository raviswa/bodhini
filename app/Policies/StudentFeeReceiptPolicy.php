<?php

namespace App\Policies;

use App\Models\StudentFeeReceipt;
use App\Models\User;

class StudentFeeReceiptPolicy
{
    public function view(User $user, StudentFeeReceipt $receipt): bool
    {
        return $user->can('read programme fee ledger')
            && (int) $receipt->school_id === current_school_id();
    }
}
