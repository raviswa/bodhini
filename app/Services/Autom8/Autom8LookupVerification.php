<?php

namespace App\Services\Autom8;

use App\Models\StudentRecord;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;

class Autom8LookupVerification
{
    public function issueToken(StudentRecord $enrollment, string $method): array
    {
        if (!in_array($method, ['pin', 'otp'], true)) {
            throw new InvalidArgumentException('invalid_method');
        }

        $token = Str::random(40);
        $expiresAt = now()->addMinutes((int) config('autom8.verification_ttl_minutes', 10));

        Cache::put($this->cacheKey($token), [
            'child_public_id' => $enrollment->public_id,
        ], $expiresAt);

        return [
            'verification_token' => $token,
            'expires_at' => $expiresAt->toIso8601String(),
            'level' => $method,
        ];
    }

    public function verifyCode(string $phone, StudentRecord $enrollment, string $code): bool
    {
        $expected = (string) config('autom8.testing_lookup_code', config('bodhini-parent-api.testing_otp'));

        return hash_equals($expected, $code);
    }

    public function assertVerified(?string $token, StudentRecord $enrollment): void
    {
        if ($token === null || $token === '') {
            throw new InvalidArgumentException('verification_required');
        }

        /** @var array{child_public_id?: string}|null $payload */
        $payload = Cache::get($this->cacheKey($token));

        if (!is_array($payload) || ($payload['child_public_id'] ?? null) !== $enrollment->public_id) {
            throw new InvalidArgumentException('verification_required');
        }
    }

    private function cacheKey(string $token): string
    {
        return 'autom8:lookup-verification:'.$token;
    }
}
