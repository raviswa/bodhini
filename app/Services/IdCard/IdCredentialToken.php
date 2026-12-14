<?php

namespace App\Services\IdCard;

use Illuminate\Support\Str;

/**
 * Opaque attendance tokens: plaintext only at issue time, hash at rest.
 */
class IdCredentialToken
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

    /**
     * Public landing URL cameras can open; scanner API uses the raw token.
     */
    public function publicUrl(string $token): string
    {
        return url('/c/'.$token);
    }

    public function nextCardNumber(int $schoolId): string
    {
        $prefix = 'ID';
        $sequence = Str::upper(Str::padLeft((string) random_int(1, 999999), 6, '0'));

        return $prefix.'-'.$schoolId.'-'.$sequence;
    }
}
