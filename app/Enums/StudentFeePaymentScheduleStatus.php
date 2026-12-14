<?php

namespace App\Enums;

enum StudentFeePaymentScheduleStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Waived = 'waived';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Paid => 'Paid',
            self::Waived => 'Waived',
        };
    }
}
