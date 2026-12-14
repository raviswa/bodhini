<?php

namespace App\Enums;

enum ProgramFeeDiscountRuleKind: string
{
    case PercentBps = 'percent_bps';
    case FixedPaise = 'fixed_paise';

    public function label(): string
    {
        return match ($this) {
            self::PercentBps => 'Percent off',
            self::FixedPaise => 'Fixed amount off',
        };
    }
}
