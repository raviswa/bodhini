<?php

namespace App\Services\Autom8;

use App\Models\TenantWhatsappChannel;
use RuntimeException;

/**
 * Verify per-channel HMAC webhooks (contract §4.4).
 */
class Autom8WebhookSignatureVerifier
{
    public function verify(
        TenantWhatsappChannel $channel,
        string $timestamp,
        string $signatureHex,
        string $rawBody,
    ): void {
        if (abs(time() - (int) $timestamp) > (int) config('autom8.signature_max_skew_seconds', 300)) {
            throw new RuntimeException('expired_timestamp');
        }

        $secrets = array_filter([
            (string) $channel->webhook_secret_primary,
            $channel->webhook_secret_secondary !== null ? (string) $channel->webhook_secret_secondary : null,
        ]);

        $signatureHex = strtolower($signatureHex);

        foreach ($secrets as $secret) {
            $candidate = $this->sign($timestamp, $rawBody, $secret);

            if (hash_equals($candidate, $signatureHex)) {
                return;
            }
        }

        throw new RuntimeException('invalid_signature');
    }

    public function sign(string $timestamp, string $rawBody, string $secret): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
    }
}
