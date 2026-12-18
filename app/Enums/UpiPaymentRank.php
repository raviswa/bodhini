<?php

namespace App\Enums;

/**
 * Payment row rank from low to high so an older event never overwrites a newer one.
 */
enum UpiPaymentRank: string
{
    case Pending = 'pending';
    case Failed = 'failed';
    case Success = 'success';
    case Refunded = 'refunded';

    public function weight(): int
    {
        return match ($this) {
            self::Pending => 1,
            self::Failed => 2,
            self::Success => 3,
            self::Refunded => 4,
        };
    }

    public function canAdvanceTo(self $next): bool
    {
        return $next->weight() >= $this->weight();
    }
}
