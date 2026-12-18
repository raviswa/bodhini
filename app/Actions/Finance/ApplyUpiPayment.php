<?php

namespace App\Actions\Finance;

use App\Enums\FeePaymentOrderStatus;
use App\Enums\UpiPaymentRank;
use App\Enums\UpiQrCodeStatus;
use App\Enums\UpiRefundReason;
use App\Models\FeePaymentOrder;
use App\Models\School;
use App\Models\SchoolPaymentSetting;
use App\Models\UpiPayment;
use App\Models\UpiQrCode;
use Illuminate\Support\Facades\DB;

/**
 * Single decision path for Razorpay UPI QR success/failure used by webhook and poller.
 */
class ApplyUpiPayment
{
    public function __construct(
        private RecordStudentFeePayment $recordPayment,
        private InitiateUpiRefund $refunds,
        private CancelOpenFeePaymentOrders $cancelOpenOrders,
    ) {}

    /**
     * @param  array{
     *     provider_txn_id: string,
     *     rank: UpiPaymentRank,
     *     amount_paise: int,
     *     fee_paise?: int|null,
     *     utr?: string|null,
     *     payer_vpa?: string|null,
     *     provider_qr_ref?: string|null,
     *     raw_payload?: array<string, mixed>|null
     * }  $incoming
     */
    public function apply(FeePaymentOrder $order, array $incoming): UpiPayment
    {
        return DB::transaction(function () use ($order, $incoming): UpiPayment {
            $order = FeePaymentOrder::query()->lockForUpdate()->findOrFail($order->id);

            $payment = UpiPayment::query()
                ->where('provider', 'razorpay')
                ->where('provider_txn_id', $incoming['provider_txn_id'])
                ->lockForUpdate()
                ->first();

            $qr = null;

            if (filled($incoming['provider_qr_ref'] ?? null)) {
                $qr = UpiQrCode::query()
                    ->where('provider', 'razorpay')
                    ->where('provider_qr_ref', $incoming['provider_qr_ref'])
                    ->where('fee_payment_order_id', $order->id)
                    ->first();
            }

            $qr ??= $order->activeQr;

            if ($payment === null) {
                $payment = UpiPayment::query()->create([
                    'school_id' => $order->school_id,
                    'fee_payment_order_id' => $order->id,
                    'upi_qr_code_id' => $qr?->id,
                    'provider' => 'razorpay',
                    'provider_txn_id' => $incoming['provider_txn_id'],
                    'rank' => UpiPaymentRank::Pending,
                    'amount_paise' => $incoming['amount_paise'],
                    'fee_paise' => $incoming['fee_paise'] ?? null,
                    'net_paise' => $this->netPaise($incoming['amount_paise'], $incoming['fee_paise'] ?? null),
                    'utr' => $incoming['utr'] ?? null,
                    'payer_vpa_masked' => $this->maskVpa($incoming['payer_vpa'] ?? null),
                    'raw_payload' => $incoming['raw_payload'] ?? null,
                ]);
            } elseif (!$payment->rank->canAdvanceTo($incoming['rank'])) {
                return $payment;
            } else {
                $payment->forceFill([
                    'amount_paise' => $incoming['amount_paise'] ?: $payment->amount_paise,
                    'fee_paise' => $incoming['fee_paise'] ?? $payment->fee_paise,
                    'net_paise' => $this->netPaise(
                        $incoming['amount_paise'] ?: $payment->amount_paise,
                        $incoming['fee_paise'] ?? $payment->fee_paise,
                    ),
                    'utr' => $incoming['utr'] ?? $payment->utr,
                    'payer_vpa_masked' => $this->maskVpa($incoming['payer_vpa'] ?? null) ?? $payment->payer_vpa_masked,
                    'upi_qr_code_id' => $payment->upi_qr_code_id ?? $qr?->id,
                    'raw_payload' => $incoming['raw_payload'] ?? $payment->raw_payload,
                ])->save();
            }

            return match ($incoming['rank']) {
                UpiPaymentRank::Success => $this->handleSuccess($order, $payment, $qr),
                UpiPaymentRank::Failed => $this->handleFailed($order, $payment),
                UpiPaymentRank::Pending => $this->handlePending($order, $payment),
                UpiPaymentRank::Refunded => $this->handleRefunded($payment),
            };
        });
    }

    private function handleSuccess(FeePaymentOrder $order, UpiPayment $payment, ?UpiQrCode $qr): UpiPayment
    {
        if ($order->upi_payment_status === FeePaymentOrderStatus::Paid) {
            if ($payment->rank !== UpiPaymentRank::Success || $payment->sole_success_marker !== 1) {
                $payment->forceFill([
                    'rank' => UpiPaymentRank::Success,
                    'is_duplicate' => true,
                    'sole_success_marker' => null,
                ])->save();
                $this->refunds->initiate($payment, UpiRefundReason::Duplicate, $payment->amount_paise);
            }

            return $payment->refresh();
        }

        $paid = $payment->amount_paise;
        $due = $order->amount_paise;
        $tolerance = (int) config('razorpay_upi_qr.amount_tolerance_paise', 1);

        if ($paid + $tolerance < $due) {
            $payment->forceFill([
                'rank' => UpiPaymentRank::Success,
                'is_mismatch' => true,
                'sole_success_marker' => null,
            ])->save();
            $order->forceFill(['upi_payment_status' => FeePaymentOrderStatus::NeedsReview])->save();
            $this->refunds->initiate($payment, UpiRefundReason::ShortPay, $paid);

            return $payment->refresh();
        }

        if (in_array($order->upi_payment_status, [FeePaymentOrderStatus::Expired, FeePaymentOrderStatus::Cancelled], true)) {
            $settings = SchoolPaymentSetting::query()->where('school_id', $order->school_id)->first();
            $payment->forceFill([
                'rank' => UpiPaymentRank::Success,
                'is_late' => true,
                'sole_success_marker' => 1,
            ])->save();

            if ($order->upi_payment_status === FeePaymentOrderStatus::Cancelled) {
                $order->forceFill(['upi_payment_status' => FeePaymentOrderStatus::PaidAfterExpiry])->save();
                $this->refunds->initiate($payment, UpiRefundReason::Cancelled, $paid);

                return $payment->refresh();
            }

            $order->forceFill([
                'upi_payment_status' => FeePaymentOrderStatus::PaidAfterExpiry,
                'late_review_until' => now()->addMinutes($settings?->lateReviewMinutes() ?? 30),
            ])->save();

            return $payment->refresh();
        }

        if (!$order->upi_payment_status->isOpenForPayment() && $order->upi_payment_status !== FeePaymentOrderStatus::NeedsReview) {
            $payment->forceFill([
                'rank' => UpiPaymentRank::Success,
                'is_duplicate' => true,
            ])->save();
            $this->refunds->initiate($payment, UpiRefundReason::Duplicate, $paid);

            return $payment->refresh();
        }

        $excess = $paid - $due;
        $isMismatch = $excess > $tolerance;

        $payment->forceFill([
            'rank' => UpiPaymentRank::Success,
            'is_mismatch' => $isMismatch,
            'sole_success_marker' => 1,
        ])->save();

        $this->closeOtherActiveQrs($order, $qr);

        if ($qr !== null) {
            $qr->forceFill([
                'status' => UpiQrCodeStatus::Paid,
                'closed_at' => now(),
            ])->save();
        }

        $school = School::query()->findOrFail($order->school_id);
        school_context()->set($school, remember: false);

        $receipt = $this->recordPayment->record(
            enrollment: $order->studentRecord()->firstOrFail(),
            amountPaise: $due,
            paymentMethod: 'razorpay_upi_qr',
            reference: $payment->utr ?? $payment->provider_txn_id,
            actor: $order->guardian,
        );

        $order->forceFill([
            'upi_payment_status' => FeePaymentOrderStatus::Paid,
            'confirmed_receipt_id' => $receipt->id,
        ])->save();

        $this->cancelOpenOrders->cancelForEnrollment(
            $order->studentRecord()->firstOrFail(),
            exceptOrderId: $order->id,
        );

        if ($isMismatch && $excess > 0) {
            $this->refunds->initiate($payment, UpiRefundReason::Mismatch, $excess);
        }

        return $payment->refresh();
    }

    private function handleFailed(FeePaymentOrder $order, UpiPayment $payment): UpiPayment
    {
        if ($order->upi_payment_status === FeePaymentOrderStatus::Paid) {
            return $payment;
        }

        $payment->forceFill(['rank' => UpiPaymentRank::Failed])->save();

        $order->forceFill([
            'upi_payment_status' => $order->holdIsOpen()
                ? FeePaymentOrderStatus::AwaitingPayment
                : FeePaymentOrderStatus::Expired,
        ])->save();

        return $payment->refresh();
    }

    private function handlePending(FeePaymentOrder $order, UpiPayment $payment): UpiPayment
    {
        if ($order->upi_payment_status === FeePaymentOrderStatus::Paid) {
            return $payment;
        }

        $payment->forceFill(['rank' => UpiPaymentRank::Pending])->save();

        $settings = SchoolPaymentSetting::query()->where('school_id', $order->school_id)->first();

        $order->forceFill([
            'upi_payment_status' => FeePaymentOrderStatus::PaymentPending,
            'pending_grace_until' => now()->addMinutes($settings?->pendingGraceMinutes() ?? 10),
        ])->save();

        return $payment->refresh();
    }

    private function handleRefunded(UpiPayment $payment): UpiPayment
    {
        $payment->forceFill(['rank' => UpiPaymentRank::Refunded])->save();

        return $payment->refresh();
    }

    private function closeOtherActiveQrs(FeePaymentOrder $order, ?UpiQrCode $keep): void
    {
        UpiQrCode::query()
            ->where('fee_payment_order_id', $order->id)
            ->where('status', UpiQrCodeStatus::Active)
            ->when($keep !== null, fn ($query) => $query->whereKeyNot($keep->id))
            ->update([
                'status' => UpiQrCodeStatus::Closed->value,
                'closed_at' => now(),
            ]);
    }

    private function netPaise(int $amountPaise, ?int $feePaise): ?int
    {
        if ($feePaise === null) {
            return null;
        }

        return max(0, $amountPaise - $feePaise);
    }

    private function maskVpa(?string $vpa): ?string
    {
        if ($vpa === null || $vpa === '') {
            return null;
        }

        $parts = explode('@', $vpa, 2);

        if (count($parts) !== 2) {
            return '***';
        }

        $local = $parts[0];
        $prefix = str($local)->substr(0, 2)->toString();

        return $prefix.'***@'.$parts[1];
    }
}
