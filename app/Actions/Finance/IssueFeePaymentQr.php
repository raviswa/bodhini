<?php

namespace App\Actions\Finance;

use App\Contracts\RazorpayQrGateway;
use App\Enums\FeePaymentOrderStatus;
use App\Enums\UpiQrCodeStatus;
use App\Exceptions\InvalidValueException;
use App\Models\FeePaymentOrder;
use App\Models\SchoolPaymentSetting;
use App\Models\UpiQrCode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class IssueFeePaymentQr
{
    public function __construct(private RazorpayQrGateway $razorpay) {}

    /**
     * @throws InvalidValueException
     */
    public function issue(FeePaymentOrder $order): UpiQrCode
    {
        $settings = SchoolPaymentSetting::query()
            ->where('school_id', $order->school_id)
            ->first();

        if ($settings === null || !$settings->razorpayUpiQrReady()) {
            throw new InvalidValueException('This campus has not enabled Razorpay UPI QR payments.');
        }

        return DB::transaction(function () use ($order, $settings): UpiQrCode {
            $order = FeePaymentOrder::query()
                ->with(['guardian', 'studentRecord.user'])
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($order->upi_payment_status->blocksNewQr() && $order->upi_payment_status !== FeePaymentOrderStatus::PaymentPending) {
                throw new InvalidValueException('A QR cannot be issued for this payment order.');
            }

            if (!$order->holdIsOpen() && $order->upi_payment_status !== FeePaymentOrderStatus::PaymentPending) {
                throw new InvalidValueException('The payment hold has ended. Start a new payment order.');
            }

            if ($order->amount_paise <= 0) {
                throw new InvalidValueException('Payment must be more than zero paise.');
            }

            if ($order->qr_reissue_count >= $settings->maxQrReissues()) {
                throw new InvalidValueException('This payment has reached the maximum number of QR codes.');
            }

            if ($order->active_qr_id !== null) {
                $previous = UpiQrCode::query()->lockForUpdate()->find($order->active_qr_id);

                if ($previous !== null && $previous->status === UpiQrCodeStatus::Active) {
                    $this->razorpay->closeQr(
                        (string) $settings->razorpay_key_id,
                        (string) $settings->razorpay_key_secret,
                        $previous->provider_qr_ref,
                    );
                    $previous->forceFill([
                        'status' => UpiQrCodeStatus::Closed,
                        'closed_at' => now(),
                    ])->save();
                }
            }

            $closeBy = now()->addMinutes($settings->qrValidityMinutes())->timestamp;
            $name = str('Fee '.$order->public_id)->substr(0, 40)->toString();

            $created = $this->razorpay->createQr(
                (string) $settings->razorpay_key_id,
                (string) $settings->razorpay_key_secret,
                [
                    'name' => $name,
                    'payment_amount' => $order->amount_paise,
                    'description' => 'Programme fees '.$order->public_id,
                    'close_by' => $closeBy,
                    'notes' => [
                        'booking_id' => $order->public_id,
                        'order_ref' => $order->public_id,
                        'customer_name' => (string) ($order->guardian?->name ?? $order->studentRecord?->user?->name ?? 'Guardian'),
                        'app' => 'upi_qr',
                    ],
                ],
            );

            $qr = UpiQrCode::query()->create([
                'school_id' => $order->school_id,
                'fee_payment_order_id' => $order->id,
                'provider' => 'razorpay',
                'provider_qr_ref' => $created['id'],
                'status' => UpiQrCodeStatus::Active,
                'payment_amount_paise' => $created['payment_amount'],
                'close_by' => Carbon::createFromTimestamp($created['close_by']),
                'image_url' => $created['image_url'],
            ]);

            $updates = [
                'active_qr_id' => $qr->id,
                'qr_reissue_count' => $order->qr_reissue_count + 1,
                'upi_payment_status' => FeePaymentOrderStatus::AwaitingPayment,
            ];

            // Hold is set only on the first QR.
            if ($order->qr_reissue_count === 0 && $order->hold_expires_at === null) {
                $updates['hold_expires_at'] = now()->addMinutes($settings->orderHoldMinutes());
            }

            $order->forceFill($updates)->save();

            return $qr->refresh();
        });
    }
}
