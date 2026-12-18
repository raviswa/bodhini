<?php

namespace App\Console\Commands;

use App\Actions\Finance\InitiateUpiRefund;
use App\Enums\UpiRefundStatus;
use App\Models\UpiRefund;
use Illuminate\Console\Command;

class RetryUpiRefunds extends Command
{
    protected $signature = 'fees:retry-upi-refunds';

    protected $description = 'Retry failed or initiated Razorpay UPI refunds up to the attempt cap.';

    public function handle(InitiateUpiRefund $refunds): int
    {
        $max = (int) config('razorpay_upi_qr.refund_max_attempts', 5);

        UpiRefund::query()
            ->with('payment')
            ->whereIn('status', [UpiRefundStatus::Initiated, UpiRefundStatus::Failed])
            ->where('attempts', '<', $max)
            ->orderBy('id')
            ->each(function (UpiRefund $refund) use ($refunds): void {
                if ($refund->payment?->is_manual) {
                    return;
                }

                $refunds->attempt($refund);
            });

        return self::SUCCESS;
    }
}
