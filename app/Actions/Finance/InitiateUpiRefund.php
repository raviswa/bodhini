<?php

namespace App\Actions\Finance;

use App\Contracts\RazorpayQrGateway;
use App\Enums\FeePaymentOrderStatus;
use App\Enums\UpiPaymentRank;
use App\Enums\UpiRefundReason;
use App\Enums\UpiRefundStatus;
use App\Exceptions\InvalidValueException;
use App\Models\FeePaymentOrder;
use App\Models\SchoolPaymentSetting;
use App\Models\UpiPayment;
use App\Models\UpiRefund;
use Illuminate\Support\Facades\DB;
use Throwable;

class InitiateUpiRefund
{
    public function __construct(private RazorpayQrGateway $razorpay) {}

    /**
     * @throws InvalidValueException
     */
    public function initiate(
        UpiPayment $payment,
        UpiRefundReason $reason,
        ?int $amountPaise = null,
        bool $markOrderRefundInitiated = false,
    ): UpiRefund {
        if ($payment->is_manual) {
            throw new InvalidValueException('A manual payment cannot be refunded through Razorpay.');
        }

        $amountPaise ??= $payment->amount_paise;

        if ($amountPaise <= 0) {
            throw new InvalidValueException('Refund amount must be more than zero paise.');
        }

        return DB::transaction(function () use ($payment, $reason, $amountPaise, $markOrderRefundInitiated): UpiRefund {
            $refund = UpiRefund::query()->create([
                'school_id' => $payment->school_id,
                'fee_payment_order_id' => $payment->fee_payment_order_id,
                'upi_payment_id' => $payment->id,
                'provider' => 'razorpay',
                'reason' => $reason,
                'status' => UpiRefundStatus::Initiated,
                'amount_paise' => $amountPaise,
                'attempts' => 0,
            ]);

            if ($markOrderRefundInitiated && $payment->fee_payment_order_id !== null) {
                FeePaymentOrder::query()->whereKey($payment->fee_payment_order_id)->update([
                    'upi_payment_status' => FeePaymentOrderStatus::RefundInitiated->value,
                ]);
            }

            $this->attempt($refund);

            return $refund->refresh();
        });
    }

    public function attempt(UpiRefund $refund): UpiRefund
    {
        if ($refund->status === UpiRefundStatus::Refunded) {
            return $refund;
        }

        if ($refund->attempts >= (int) config('razorpay_upi_qr.refund_max_attempts', 5)) {
            $refund->forceFill(['status' => UpiRefundStatus::Failed])->save();

            if ($refund->fee_payment_order_id !== null) {
                FeePaymentOrder::query()->whereKey($refund->fee_payment_order_id)->update([
                    'upi_payment_status' => FeePaymentOrderStatus::RefundFailed->value,
                ]);
            }

            return $refund->refresh();
        }

        $settings = SchoolPaymentSetting::query()->where('school_id', $refund->school_id)->first();
        $payment = $refund->payment;

        if ($settings === null || $payment === null) {
            throw new InvalidValueException('Refund cannot run without school Razorpay credentials and a payment.');
        }

        $refund->forceFill(['attempts' => $refund->attempts + 1])->save();

        try {
            $result = $this->razorpay->refund(
                (string) $settings->razorpay_key_id,
                (string) $settings->razorpay_key_secret,
                $payment->provider_txn_id,
                $refund->amount_paise,
            );

            $refund->forceFill([
                'provider_refund_id' => $result['id'],
                'status' => UpiRefundStatus::Refunded,
                'refunded_at' => now(),
                'last_error' => null,
            ])->save();

            if ($payment->rank->canAdvanceTo(UpiPaymentRank::Refunded)) {
                $payment->forceFill(['rank' => UpiPaymentRank::Refunded])->save();
            }

            if ($refund->fee_payment_order_id !== null && in_array($refund->reason, [
                UpiRefundReason::Cancelled,
                UpiRefundReason::AutoLate,
                UpiRefundReason::Late,
                UpiRefundReason::Owner,
            ], true)) {
                FeePaymentOrder::query()->whereKey($refund->fee_payment_order_id)->update([
                    'upi_payment_status' => FeePaymentOrderStatus::Refunded->value,
                ]);
            }
        } catch (Throwable $exception) {
            $refund->forceFill([
                'status' => UpiRefundStatus::Failed,
                'last_error' => $exception->getMessage(),
            ])->save();

            if ($refund->attempts >= (int) config('razorpay_upi_qr.refund_max_attempts', 5) && $refund->fee_payment_order_id !== null) {
                FeePaymentOrder::query()->whereKey($refund->fee_payment_order_id)->update([
                    'upi_payment_status' => FeePaymentOrderStatus::RefundFailed->value,
                ]);
            }
        }

        return $refund->refresh();
    }
}
