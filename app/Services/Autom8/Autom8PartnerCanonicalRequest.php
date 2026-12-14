<?php

namespace App\Services\Autom8;

/**
 * Build the UTF-8 canonical string for Autom8 partner Ed25519 signatures.
 */
class Autom8PartnerCanonicalRequest
{
    public function bodySha256Hex(string $rawBody): string
    {
        return hash('sha256', $rawBody);
    }

    public function build(string $timestamp, string $method, string $pathAndQuery, string $rawBody): string
    {
        $digest = $this->bodySha256Hex($rawBody);

        return "v1.{$timestamp}.{$method}.{$pathAndQuery}.{$digest}";
    }
}
