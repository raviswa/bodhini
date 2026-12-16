<?php

namespace App\Services\Autom8;

use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Verify Autom8 → Bodhini partner requests (completion callback, lookup).
 */
class Autom8PartnerSignatureVerifier
{
    public function __construct(private Autom8PartnerCanonicalRequest $canonical) {}

    public function verify(
        string $kid,
        string $timestamp,
        string $nonce,
        string $signatureHeader,
        string $method,
        string $pathAndQuery,
        string $rawBody,
    ): void {
        if (abs(time() - (int) $timestamp) > (int) config('autom8.signature_max_skew_seconds', 300)) {
            throw new RuntimeException('expired_timestamp');
        }

        $publicKeyHex = config('autom8.verify_public_keys.'.$kid);

        if (!is_string($publicKeyHex) || $publicKeyHex === '') {
            throw new RuntimeException('invalid_signature');
        }

        if (!str_starts_with($signatureHeader, 'v1=')) {
            throw new RuntimeException('invalid_signature');
        }

        $signatureBytes = base64_decode(substr($signatureHeader, 3), true);

        if ($signatureBytes === false) {
            throw new RuntimeException('invalid_signature');
        }

        $canonical = $this->canonical->build($timestamp, strtoupper($method), $pathAndQuery, $rawBody);
        $publicKey = sodium_hex2bin($publicKeyHex);
        $valid = sodium_crypto_sign_verify_detached($signatureBytes, $canonical, $publicKey);

        if (!$valid) {
            throw new RuntimeException('invalid_signature');
        }

        // Consume nonce only after the signature is valid so callers cannot burn
        // a victim's nonce without a valid signature.
        $cacheKey = 'autom8:partner-nonce:'.$kid.':'.$nonce;

        if (!Cache::add($cacheKey, true, now()->addMinutes(10))) {
            throw new RuntimeException('replayed_nonce');
        }
    }
}
