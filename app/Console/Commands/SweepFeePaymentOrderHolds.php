<?php

namespace App\Console\Commands;

use App\Contracts\RazorpayQrGateway;
use App\Enums\FeePaymentOrderStatus;
use App\Enums\UpiQrCodeStatus;
use App\Models\FeePaymentOrder;
use App\Models\SchoolPaymentSetting;
use Illuminate\Console\Command;

class SweepFeePaymentOrderHolds extends Command
{
    protected $signature = 'fees:sweep-upi-holds';

    protected $description = 'Expire awaiting Razorpay UPI fee payment orders whose hold has ended.';

    public function handle(RazorpayQrGateway $razorpay): int
    {
        FeePaymentOrder::query()
            ->where('upi_payment_status', FeePaymentOrderStatus::AwaitingPayment)
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', now())
            ->orderBy('id')
            ->each(function (FeePaymentOrder $order) use ($razorpay): void {
                $settings = SchoolPaymentSetting::query()->where('school_id', $order->school_id)->first();
                $qr = $order->activeQr;

                if ($qr !== null && $qr->status === UpiQrCodeStatus::Active && $settings?->razorpayUpiQrReady()) {
                    $razorpay->closeQr(
                        (string) $settings->razorpay_key_id,
                        (string) $settings->razorpay_key_secret,
                        $qr->provider_qr_ref,
                    );
                    $qr->forceFill([
                        'status' => UpiQrCodeStatus::Closed,
                        'closed_at' => now(),
                    ])->save();
                }

                $order->forceFill(['upi_payment_status' => FeePaymentOrderStatus::Expired])->save();
            });

        return self::SUCCESS;
    }
}
