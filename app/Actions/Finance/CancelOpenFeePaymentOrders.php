<?php

namespace App\Actions\Finance;

use App\Contracts\RazorpayQrGateway;
use App\Enums\FeePaymentOrderStatus;
use App\Enums\UpiQrCodeStatus;
use App\Models\FeePaymentOrder;
use App\Models\SchoolPaymentSetting;
use App\Models\StudentRecord;

/**
 * Cancel open Razorpay fee payment holds after cash or another rail clears dues.
 */
class CancelOpenFeePaymentOrders
{
    public function __construct(private RazorpayQrGateway $razorpay) {}

    public function cancelForEnrollment(StudentRecord $enrollment, ?int $exceptOrderId = null): int
    {
        $cancelled = 0;

        FeePaymentOrder::query()
            ->where('student_record_id', $enrollment->id)
            ->whereIn('upi_payment_status', [
                FeePaymentOrderStatus::Created,
                FeePaymentOrderStatus::AwaitingPayment,
                FeePaymentOrderStatus::PaymentPending,
                FeePaymentOrderStatus::NeedsReview,
            ])
            ->when($exceptOrderId !== null, fn ($query) => $query->whereKeyNot($exceptOrderId))
            ->orderBy('id')
            ->each(function (FeePaymentOrder $order) use (&$cancelled): void {
                $settings = SchoolPaymentSetting::query()->where('school_id', $order->school_id)->first();
                $qr = $order->activeQr;

                if ($qr !== null && $qr->status === UpiQrCodeStatus::Active && $settings?->razorpayUpiQrReady()) {
                    $this->razorpay->closeQr(
                        (string) $settings->razorpay_key_id,
                        (string) $settings->razorpay_key_secret,
                        $qr->provider_qr_ref,
                    );
                    $qr->forceFill([
                        'status' => UpiQrCodeStatus::Closed,
                        'closed_at' => now(),
                    ])->save();
                }

                $order->forceFill(['upi_payment_status' => FeePaymentOrderStatus::Cancelled])->save();
                $cancelled++;
            });

        return $cancelled;
    }
}
