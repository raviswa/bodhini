<?php

namespace App\Jobs;

use App\Actions\Finance\ApplyUpiPayment;
use App\Enums\UpiPaymentRank;
use App\Models\FeePaymentOrder;
use App\Models\UpiQrCode;
use App\Models\UpiUnmatchedPayment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessRazorpayUpiWebhook implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public int $schoolId,
        public array $payload,
    ) {}

    public function handle(ApplyUpiPayment $apply): void
    {
        $event = (string) ($this->payload['event'] ?? '');
        $entity = $this->payload['payload'] ?? [];

        if (!$this->isUpiQrEvent($event, $entity)) {
            return;
        }

        $paymentEntity = $this->paymentEntity($entity);
        $qrEntity = $this->qrEntity($entity);
        $notes = $this->notes($paymentEntity, $qrEntity);

        if (($notes['app'] ?? null) !== 'upi_qr' && !str_starts_with($event, 'qr_code.')) {
            return;
        }

        $order = $this->resolveOrder($notes, $qrEntity);

        if ($order === null) {
            UpiUnmatchedPayment::query()->create([
                'school_id' => $this->schoolId,
                'provider' => 'razorpay',
                'provider_event_id' => isset($this->payload['id']) ? (string) $this->payload['id'] : null,
                'provider_txn_id' => isset($paymentEntity['id']) ? (string) $paymentEntity['id'] : null,
                'provider_qr_ref' => isset($qrEntity['id']) ? (string) $qrEntity['id'] : null,
                'event_type' => $event,
                'payload' => $this->payload,
            ]);

            return;
        }

        $rank = $this->rankFor($event, $paymentEntity);

        if ($rank === null) {
            return;
        }

        try {
            $apply->apply($order, [
                'provider_txn_id' => (string) ($paymentEntity['id'] ?? ('evt_'.($this->payload['id'] ?? uniqid('rzp_', true)))),
                'rank' => $rank,
                'amount_paise' => (int) ($paymentEntity['amount'] ?? $qrEntity['payments_amount_received'] ?? $order->amount_paise),
                'fee_paise' => isset($paymentEntity['fee']) ? (int) $paymentEntity['fee'] : null,
                'utr' => $this->utrFrom($paymentEntity),
                'payer_vpa' => isset($paymentEntity['vpa']) ? (string) $paymentEntity['vpa'] : null,
                'provider_qr_ref' => isset($qrEntity['id']) ? (string) $qrEntity['id'] : null,
                'raw_payload' => $this->payload,
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @param  array<string, mixed>  $entity
     */
    private function isUpiQrEvent(string $event, array $entity): bool
    {
        if (str_starts_with($event, 'qr_code.')) {
            return true;
        }

        return in_array($event, ['payment.captured', 'payment.failed', 'payment.authorized', 'payment.pending'], true);
    }

    /**
     * @param  array<string, mixed>  $entity
     * @return array<string, mixed>
     */
    private function paymentEntity(array $entity): array
    {
        if (isset($entity['payment']['entity']) && is_array($entity['payment']['entity'])) {
            return $entity['payment']['entity'];
        }

        if (isset($entity['qr_code']['entity']['payments']['items'][0]) && is_array($entity['qr_code']['entity']['payments']['items'][0])) {
            return $entity['qr_code']['entity']['payments']['items'][0];
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $entity
     * @return array<string, mixed>
     */
    private function qrEntity(array $entity): array
    {
        if (isset($entity['qr_code']['entity']) && is_array($entity['qr_code']['entity'])) {
            return $entity['qr_code']['entity'];
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $paymentEntity
     * @param  array<string, mixed>  $qrEntity
     * @return array<string, mixed>
     */
    private function notes(array $paymentEntity, array $qrEntity): array
    {
        $notes = $paymentEntity['notes'] ?? $qrEntity['notes'] ?? [];

        return is_array($notes) ? $notes : [];
    }

    /**
     * @param  array<string, mixed>  $notes
     * @param  array<string, mixed>  $qrEntity
     */
    private function resolveOrder(array $notes, array $qrEntity): ?FeePaymentOrder
    {
        $bookingId = $notes['booking_id'] ?? $notes['order_ref'] ?? null;

        if (filled($bookingId)) {
            $order = FeePaymentOrder::query()
                ->where('school_id', $this->schoolId)
                ->where('public_id', (string) $bookingId)
                ->first();

            if ($order !== null) {
                return $order;
            }
        }

        if (filled($qrEntity['id'] ?? null)) {
            $qr = UpiQrCode::query()
                ->where('school_id', $this->schoolId)
                ->where('provider', 'razorpay')
                ->where('provider_qr_ref', (string) $qrEntity['id'])
                ->first();

            return $qr?->feePaymentOrder;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $paymentEntity
     */
    private function rankFor(string $event, array $paymentEntity): ?UpiPaymentRank
    {
        if (in_array($event, ['qr_code.credited', 'payment.captured'], true)) {
            return UpiPaymentRank::Success;
        }

        if ($event === 'payment.failed') {
            return UpiPaymentRank::Failed;
        }

        if (in_array($event, ['payment.authorized', 'payment.pending'], true)) {
            return UpiPaymentRank::Pending;
        }

        $status = (string) ($paymentEntity['status'] ?? '');

        return match ($status) {
            'captured' => UpiPaymentRank::Success,
            'failed' => UpiPaymentRank::Failed,
            'authorized', 'pending' => UpiPaymentRank::Pending,
            'refunded' => UpiPaymentRank::Refunded,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $paymentEntity
     */
    private function utrFrom(array $paymentEntity): ?string
    {
        $acquirer = is_array($paymentEntity['acquirer_data'] ?? null) ? $paymentEntity['acquirer_data'] : [];

        foreach (['rrn', 'upi_transaction_id', 'transaction_id'] as $key) {
            if (filled($acquirer[$key] ?? null)) {
                return (string) $acquirer[$key];
            }
        }

        return null;
    }
}
