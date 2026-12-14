<?php

namespace App\Enums;

enum StudentGuardianLeaveStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
}
