<?php

namespace App\Enums;

/**
 * Append-only student fee ledger line kinds.
 *
 * Positive amounts increase what the family owes; negative amounts reduce it.
 */
enum StudentFeeLedgerEntryType: string
{
    case Charge = 'charge';
    case Discount = 'discount';
    case Payment = 'payment';
    case Adjustment = 'adjustment';
    case Waiver = 'waiver';

    public function signedMultiplier(): int
    {
        return match ($this) {
            self::Charge => 1,
            self::Discount, self::Payment, self::Waiver => -1,
            self::Adjustment => 1,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Charge => 'Charge',
            self::Discount => 'Discount',
            self::Payment => 'Payment',
            self::Adjustment => 'Adjustment',
            self::Waiver => 'Waiver',
        };
    }
}