<?php

namespace App\Actions\Finance;

use App\Enums\FeePaymentOrderStatus;
use App\Enums\UpiPaymentRank;
use App\Exceptions\InvalidValueException;
use App\Models\FeePaymentOrder;
use App\Models\School;
use App\Models\UpiPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Staff accepts a payment that arrived after the order hold expired.
 */
class AcceptLateUpiPayment
{
    public function __construct(private RecordStudentFeePayment $recordPayment) {}

    /**
     * @throws InvalidValueException
     */
    public function accept(FeePaymentOrder $order, ?User $actor = null): FeePaymentOrder
    {
        return DB::transaction(function () use ($order, $actor): FeePaymentOrder {
            $order = FeePaymentOrder::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->upi_payment_status !== FeePaymentOrderStatus::PaidAfterExpiry) {
                throw new InvalidValueException('Only a payment after expiry can be accepted.');
            }

            $payment = UpiPayment::query()
                ->where('fee_payment_order_id', $order->id)
                ->where('rank', UpiPaymentRank::Success)
                ->where('is_late', true)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($payment === null) {
                throw new InvalidValueException('No late success payment is attached to this order.');
            }

            $school = School::query()->findOrFail($order->school_id);
            school_context()->set($school, remember: false);

            $receipt = $this->recordPayment->record(
                enrollment: $order->studentRecord()->firstOrFail(),
                amountPaise: $order->amount_paise,
                paymentMethod: 'razorpay_upi_qr',
                reference: $payment->utr ?? $payment->provider_txn_id,
                actor: $actor ?? $order->guardian,
            );

            $order->forceFill([
                'upi_payment_status' => FeePaymentOrderStatus::Paid,
                'confirmed_receipt_id' => $receipt->id,
                'late_review_until' => null,
            ])->save();

            return $order->refresh();
        });
    }
}
