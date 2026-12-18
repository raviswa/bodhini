<?php

namespace App\Contracts;

/**
 * Razorpay dynamic UPI QR API for a school's own merchant account.
 *
 * Amounts crossing this boundary are always paise.
 */
interface RazorpayQrGateway
{
    /**
     * @param  array{
     *     name: string,
     *     payment_amount: int,
     *     description: string,
     *     close_by: int,
     *     notes: array<string, string>
     * }  $payload
     * @return array{id: string, payment_amount: int, close_by: int, image_url: string|null, status: string}
     */
    public function createQr(string $keyId, string $keySecret, array $payload): array;

    /**
     * Close a QR. HTTP 400/404 are treated as already closed.
     */
    public function closeQr(string $keyId, string $keySecret, string $providerQrRef): void;

    /**
     * @return array{id: string, status: string, payment_amount: int, payments_amount_received: int, close_by: int, image_url: string|null}
     */
    public function getQr(string $keyId, string $keySecret, string $providerQrRef): array;

    /**
     * @return array{id: string, status: string, amount: int, fee: int|null, acquirer_data: array<string, mixed>, vpa: string|null}
     */
    public function getPayment(string $keyId, string $keySecret, string $providerTxnId): array;

    /**
     * @return array{id: string, status: string, amount: int}
     */
    public function refund(string $keyId, string $keySecret, string $providerTxnId, int $amountPaise): array;
}
