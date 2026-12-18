<?php

namespace App\Enums;

enum UpiRefundReason: string
{
    case Duplicate = 'duplicate';
    case Late = 'late';
    case Cancelled = 'cancelled';
    case Mismatch = 'mismatch';
    case Owner = 'owner';
    case AutoLate = 'auto_late';
    case Superseded = 'superseded';
    case ShortPay = 'short_pay';
}
