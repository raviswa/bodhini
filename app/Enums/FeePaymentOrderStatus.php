<?php

namespace App\Enums;

enum FeePaymentOrderStatus: string
{
    case Created = 'created';
    case AwaitingPayment = 'awaiting_payment';
    case PaymentPending = 'payment_pending';
    case Paid = 'paid';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case PaidAfterExpiry = 'paid_after_expiry';
    case NeedsReview = 'needs_review';
    case RefundInitiated = 'refund_initiated';
    case Refunded = 'refunded';
    case RefundFailed = 'refund_failed';

    public function blocksNewQr(): bool
    {
        return in_array($this, [
            self::Paid,
            self::RefundInitiated,
            self::Refunded,
            self::RefundFailed,
            self::Expired,
            self::Cancelled,
            self::PaidAfterExpiry,
        ], true);
    }

    public function isOpenForPayment(): bool
    {
        return in_array($this, [
            self::Created,
            self::AwaitingPayment,
            self::PaymentPending,
        ], true);
    }
}
