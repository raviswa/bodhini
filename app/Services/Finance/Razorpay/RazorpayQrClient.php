<?php

namespace App\Services\Finance\Razorpay;

use App\Contracts\RazorpayQrGateway;
use App\Exceptions\InvalidValueException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class RazorpayQrClient implements RazorpayQrGateway
{
    public function createQr(string $keyId, string $keySecret, array $payload): array
    {
        $response = $this->client($keyId, $keySecret)
            ->post('/payments/qr_codes', [
                'type' => 'upi_qr',
                'usage' => 'single_use',
                'fixed_amount' => true,
                'name' => $payload['name'],
                'payment_amount' => $payload['payment_amount'],
                'description' => $payload['description'],
                'close_by' => $payload['close_by'],
                'notes' => $payload['notes'],
            ])
            ->throw()
            ->json();

        return [
            'id' => (string) $response['id'],
            'payment_amount' => (int) $response['payment_amount'],
            'close_by' => (int) $response['close_by'],
            'image_url' => isset($response['image_url']) ? (string) $response['image_url'] : null,
            'status' => (string) ($response['status'] ?? 'active'),
        ];
    }

    public function closeQr(string $keyId, string $keySecret, string $providerQrRef): void
    {
        try {
            $this->client($keyId, $keySecret)
                ->post('/payments/qr_codes/'.$providerQrRef.'/close')
                ->throw();
        } catch (RequestException $exception) {
            $status = $exception->response?->status();

            if (in_array($status, [400, 404], true)) {
                return;
            }

            throw $exception;
        }
    }

    public function getQr(string $keyId, string $keySecret, string $providerQrRef): array
    {
        $response = $this->client($keyId, $keySecret)
            ->get('/payments/qr_codes/'.$providerQrRef)
            ->throw()
            ->json();

        return [
            'id' => (string) $response['id'],
            'status' => (string) ($response['status'] ?? ''),
            'payment_amount' => (int) ($response['payment_amount'] ?? 0),
            'payments_amount_received' => (int) ($response['payments_amount_received'] ?? 0),
            'close_by' => (int) ($response['close_by'] ?? 0),
            'image_url' => isset($response['image_url']) ? (string) $response['image_url'] : null,
        ];
    }

    public function getPayment(string $keyId, string $keySecret, string $providerTxnId): array
    {
        $response = $this->client($keyId, $keySecret)
            ->get('/payments/'.$providerTxnId)
            ->throw()
            ->json();

        return [
            'id' => (string) $response['id'],
            'status' => (string) ($response['status'] ?? ''),
            'amount' => (int) ($response['amount'] ?? 0),
            'fee' => isset($response['fee']) ? (int) $response['fee'] : null,
            'acquirer_data' => is_array($response['acquirer_data'] ?? null) ? $response['acquirer_data'] : [],
            'vpa' => isset($response['vpa']) ? (string) $response['vpa'] : null,
        ];
    }

    public function refund(string $keyId, string $keySecret, string $providerTxnId, int $amountPaise): array
    {
        if ($amountPaise <= 0) {
            throw new InvalidValueException('Refund amount must be more than zero paise.');
        }

        $response = $this->client($keyId, $keySecret)
            ->post('/payments/'.$providerTxnId.'/refund', [
                'amount' => $amountPaise,
            ])
            ->throw()
            ->json();

        return [
            'id' => (string) $response['id'],
            'status' => (string) ($response['status'] ?? ''),
            'amount' => (int) ($response['amount'] ?? $amountPaise),
        ];
    }

    private function client(string $keyId, string $keySecret): PendingRequest
    {
        return Http::baseUrl((string) config('razorpay_upi_qr.base_url'))
            ->withBasicAuth($keyId, $keySecret)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('razorpay_upi_qr.timeout_seconds', 10))
            ->connectTimeout((int) config('razorpay_upi_qr.connect_timeout_seconds', 3))
            ->retry(2, 200, throw: false);
    }
}
