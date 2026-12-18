<?php

namespace App\Services\Finance\Razorpay;

use App\Contracts\RazorpayQrGateway;
use Illuminate\Support\Str;

/**
 * In-memory Razorpay UPI QR gateway for tests.
 */
class FakeRazorpayQrClient implements RazorpayQrGateway
{
    /** @var array<string, array<string, mixed>> */
    public array $qrs = [];

    /** @var array<string, array<string, mixed>> */
    public array $payments = [];

    /** @var array<string, array<string, mixed>> */
    public array $refunds = [];

    public function createQr(string $keyId, string $keySecret, array $payload): array
    {
        $id = 'qr_'.Str::lower(Str::random(14));

        $qr = [
            'id' => $id,
            'payment_amount' => (int) $payload['payment_amount'],
            'close_by' => (int) $payload['close_by'],
            'image_url' => 'https://example.test/qr/'.$id.'.png',
            'status' => 'active',
            'payments_amount_received' => 0,
            'notes' => $payload['notes'],
            'closed' => false,
        ];

        $this->qrs[$id] = $qr;

        return [
            'id' => $id,
            'payment_amount' => $qr['payment_amount'],
            'close_by' => $qr['close_by'],
            'image_url' => $qr['image_url'],
            'status' => $qr['status'],
        ];
    }

    public function closeQr(string $keyId, string $keySecret, string $providerQrRef): void
    {
        if (!isset($this->qrs[$providerQrRef])) {
            return;
        }

        $this->qrs[$providerQrRef]['closed'] = true;
        $this->qrs[$providerQrRef]['status'] = 'closed';
    }

    public function getQr(string $keyId, string $keySecret, string $providerQrRef): array
    {
        $qr = $this->qrs[$providerQrRef] ?? [
            'id' => $providerQrRef,
            'status' => 'closed',
            'payment_amount' => 0,
            'payments_amount_received' => 0,
            'close_by' => now()->subMinute()->timestamp,
            'image_url' => null,
        ];

        return [
            'id' => (string) $qr['id'],
            'status' => (string) $qr['status'],
            'payment_amount' => (int) $qr['payment_amount'],
            'payments_amount_received' => (int) $qr['payments_amount_received'],
            'close_by' => (int) $qr['close_by'],
            'image_url' => $qr['image_url'] ?? null,
        ];
    }

    public function getPayment(string $keyId, string $keySecret, string $providerTxnId): array
    {
        $payment = $this->payments[$providerTxnId] ?? [
            'id' => $providerTxnId,
            'status' => 'captured',
            'amount' => 0,
            'fee' => 0,
            'acquirer_data' => [],
            'vpa' => null,
        ];

        return [
            'id' => (string) $payment['id'],
            'status' => (string) $payment['status'],
            'amount' => (int) $payment['amount'],
            'fee' => isset($payment['fee']) ? (int) $payment['fee'] : null,
            'acquirer_data' => $payment['acquirer_data'] ?? [],
            'vpa' => $payment['vpa'] ?? null,
        ];
    }

    public function refund(string $keyId, string $keySecret, string $providerTxnId, int $amountPaise): array
    {
        $id = 'rfnd_'.Str::lower(Str::random(12));

        $this->refunds[$id] = [
            'id' => $id,
            'payment_id' => $providerTxnId,
            'amount' => $amountPaise,
            'status' => 'processed',
        ];

        if (isset($this->payments[$providerTxnId])) {
            $this->payments[$providerTxnId]['status'] = 'refunded';
        }

        return [
            'id' => $id,
            'status' => 'processed',
            'amount' => $amountPaise,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function seedPayment(string $providerTxnId, array $attributes): void
    {
        $this->payments[$providerTxnId] = array_merge([
            'id' => $providerTxnId,
            'status' => 'captured',
            'amount' => 0,
            'fee' => 0,
            'acquirer_data' => ['rrn' => 'UTR'.Str::upper(Str::random(8))],
            'vpa' => 'parent@okbank',
        ], $attributes);
    }

    public function markQrPaid(string $providerQrRef, int $amountPaise): void
    {
        if (!isset($this->qrs[$providerQrRef])) {
            return;
        }

        $this->qrs[$providerQrRef]['payments_amount_received'] = $amountPaise;
        $this->qrs[$providerQrRef]['status'] = 'closed';
    }
}
