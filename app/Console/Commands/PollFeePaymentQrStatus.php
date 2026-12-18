<?php

namespace App\Console\Commands;

use App\Actions\Finance\ApplyUpiPayment;
use App\Contracts\RazorpayQrGateway;
use App\Enums\FeePaymentOrderStatus;
use App\Enums\UpiPaymentRank;
use App\Enums\UpiQrCodeStatus;
use App\Models\FeePaymentOrder;
use App\Models\SchoolPaymentSetting;
use Illuminate\Console\Command;

class PollFeePaymentQrStatus extends Command
{
    protected $signature = 'fees:poll-upi-qr-status';

    protected $description = 'Poll Razorpay for open fee payment QRs when webhooks may have been missed.';

    public function handle(RazorpayQrGateway $razorpay, ApplyUpiPayment $apply): int
    {
        FeePaymentOrder::query()
            ->with('activeQr')
            ->whereIn('upi_payment_status', [
                FeePaymentOrderStatus::AwaitingPayment,
                FeePaymentOrderStatus::PaymentPending,
            ])
            ->whereNotNull('active_qr_id')
            ->orderBy('id')
            ->each(function (FeePaymentOrder $order) use ($razorpay, $apply): void {
                $settings = SchoolPaymentSetting::query()->where('school_id', $order->school_id)->first();
                $qr = $order->activeQr;

                if ($settings === null || !$settings->razorpayUpiQrReady() || $qr === null) {
                    return;
                }

                $remote = $razorpay->getQr(
                    (string) $settings->razorpay_key_id,
                    (string) $settings->razorpay_key_secret,
                    $qr->provider_qr_ref,
                );

                if ((int) $remote['payments_amount_received'] > 0) {
                    $apply->apply($order, [
                        'provider_txn_id' => 'poll_'.$qr->provider_qr_ref,
                        'rank' => UpiPaymentRank::Success,
                        'amount_paise' => (int) $remote['payments_amount_received'],
                        'provider_qr_ref' => $qr->provider_qr_ref,
                        'raw_payload' => $remote,
                    ]);

                    return;
                }

                if ($qr->status === UpiQrCodeStatus::Active && $qr->isExpiredAtClock()) {
                    $qr->forceFill([
                        'status' => UpiQrCodeStatus::Expired,
                        'closed_at' => now(),
                    ])->save();
                }

                if (
                    $order->upi_payment_status === FeePaymentOrderStatus::PaymentPending
                    && $order->pending_grace_until !== null
                    && $order->pending_grace_until->lte(now())
                    && (int) $remote['payments_amount_received'] === 0
                ) {
                    $order->forceFill(['upi_payment_status' => FeePaymentOrderStatus::NeedsReview])->save();
                }
            });

        return self::SUCCESS;
    }
}
