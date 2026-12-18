<?php

namespace App\Enums;

enum StaticUpaClaimStatus: string
{
    case Pending = 'pending';
    case Matched = 'matched';
    case StaffConfirmed = 'staff_confirmed';
    case Rejected = 'rejected';
}
