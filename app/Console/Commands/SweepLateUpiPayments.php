<?php

namespace App\Console\Commands;

use App\Actions\Finance\InitiateUpiRefund;
use App\Enums\FeePaymentOrderStatus;
use App\Enums\UpiPaymentRank;
use App\Enums\UpiRefundReason;
use App\Models\FeePaymentOrder;
use App\Models\UpiPayment;
use Illuminate\Console\Command;

class SweepLateUpiPayments extends Command
{
    protected $signature = 'fees:sweep-late-upi';

    protected $description = 'Auto-refund Razorpay UPI payments left in paid_after_expiry past the late review window.';

    public function handle(InitiateUpiRefund $refunds): int
    {
        FeePaymentOrder::query()
            ->where('upi_payment_status', FeePaymentOrderStatus::PaidAfterExpiry)
            ->whereNotNull('late_review_until')
            ->where('late_review_until', '<=', now())
            ->orderBy('id')
            ->each(function (FeePaymentOrder $order) use ($refunds): void {
                $payment = UpiPayment::query()
                    ->where('fee_payment_order_id', $order->id)
                    ->where('rank', UpiPaymentRank::Success)
                    ->where('is_late', true)
                    ->where('is_manual', false)
                    ->orderByDesc('id')
                    ->first();

                if ($payment === null) {
                    return;
                }

                $refunds->initiate(
                    $payment,
                    UpiRefundReason::AutoLate,
                    $payment->amount_paise,
                    markOrderRefundInitiated: true,
                );
            });

        return self::SUCCESS;
    }
}
