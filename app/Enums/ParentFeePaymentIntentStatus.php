<?php

namespace App\Enums;

/**
 * Where a guardian's online fee payment attempt stands.
 */
enum ParentFeePaymentIntentStatus: string
{
    case Created = 'created';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}
