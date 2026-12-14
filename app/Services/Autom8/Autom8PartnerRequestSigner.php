<?php

namespace App\Services\Autom8;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sign outbound partner requests with Bodhini's Ed25519 private key.
 */
class Autom8PartnerRequestSigner
{
    public function __construct(private Autom8PartnerCanonicalRequest $canonical) {}

    /**
     * @return array{
     *     kid: string,
     *     timestamp: string,
     *     nonce: string,
     *     signature: string,
     *     headers: array<string, string>
     * }
     */
    public function sign(string $method, string $pathAndQuery, string $rawBody, ?string $correlationId = null): array
    {
        $seedHex = (string) config('autom8.partner_private_key_seed_hex');

        if ($seedHex === '') {
            throw new RuntimeException('AUTOM8 partner signing key is not configured.');
        }

        $seed = sodium_hex2bin($seedHex);
        $keyPair = sodium_crypto_sign_seed_keypair($seed);
        $secretKey = sodium_crypto_sign_secretkey($keyPair);

        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $canonical = $this->canonical->build($timestamp, strtoupper($method), $pathAndQuery, $rawBody);
        $signatureBytes = sodium_crypto_sign_detached($canonical, $secretKey);
        $signature = 'v1='.base64_encode($signatureBytes);

        $kid = (string) config('autom8.partner_key_id');
        $correlationId ??= (string) Str::ulid();

        return [
            'kid' => $kid,
            'timestamp' => $timestamp,
            'nonce' => $nonce,
            'signature' => $signature,
            'headers' => [
                'X-Autom8-Key-Id' => $kid,
                'X-Autom8-Timestamp' => $timestamp,
                'X-Autom8-Nonce' => $nonce,
                'X-Autom8-Signature' => $signature,
                'X-Correlation-Id' => $correlationId,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
        ];
    }
}
