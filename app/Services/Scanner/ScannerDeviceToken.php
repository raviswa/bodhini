<?php

namespace App\Services\Scanner;

/**
 * Opaque device API tokens: plaintext once at register, hash at rest.
 */
class ScannerDeviceToken
{
    /**
     * @return array{token: string, hash: string}
     */
    public function generate(): array
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        return [
            'token' => $token,
            'hash' => hash('sha256', $token),
        ];
    }

    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
