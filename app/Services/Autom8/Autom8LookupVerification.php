<?php

namespace App\Services\Autom8;

use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

class Autom8LookupVerification
{
    public function issueToken(StudentRecord $enrollment, string $method, ?string $guardianPhone = null): array
    {
        if (!in_array($method, ['pin', 'otp'], true)) {
            throw new InvalidArgumentException('invalid_method');
        }

        $token = Str::random(40);
        $expiresAt = now()->addMinutes((int) config('autom8.verification_ttl_minutes', 10));

        Cache::put($this->tokenCacheKey($token), [
            'child_public_id' => $enrollment->public_id,
            'guardian_phone' => $guardianPhone,
        ], $expiresAt);

        return [
            'verification_token' => $token,
            'expires_at' => $expiresAt->toIso8601String(),
            'level' => $method,
        ];
    }

    public function guardianPhoneForToken(?string $token): ?string
    {
        if ($token === null || $token === '') {
            return null;
        }

        /** @var array{guardian_phone?: string}|null $payload */
        $payload = Cache::get($this->tokenCacheKey($token));

        $phone = $payload['guardian_phone'] ?? null;

        return is_string($phone) && $phone !== '' ? $phone : null;
    }

    /**
     * Issue a one-time code for WhatsApp delivery. Plaintext is returned only so
     * Autom8 can send it; Bodhini stores a hash.
     *
     * @return array{expires_in: int, code?: string}
     */
    public function issueOtp(string $phoneE164, StudentRecord $enrollment): array
    {
        if (!$this->guardianIsLinkedToChild($phoneE164, $enrollment)) {
            throw new InvalidArgumentException('verification_required');
        }

        $ttl = (int) config('autom8.otp_ttl_seconds', 300);
        $code = app()->environment('testing')
            ? (string) config('autom8.testing_lookup_code')
            : (string) random_int(100000, 999999);

        Cache::put($this->otpCacheKey($phoneE164, $enrollment), Hash::make($code), $ttl);

        $payload = ['expires_in' => $ttl];

        // Local/staging helpers only — never echo OTP in production responses.
        if (!app()->isProduction()) {
            $payload['code'] = $code;
        }

        return $payload;
    }

    public function verifyCode(string $phone, StudentRecord $enrollment, string $code, string $method = 'otp'): bool
    {
        if ($phone === '' || $code === '') {
            return false;
        }

        if (!$this->guardianIsLinkedToChild($phone, $enrollment)) {
            return false;
        }

        if (app()->environment('testing')) {
            $expected = (string) config('autom8.testing_lookup_code');

            return hash_equals($expected, $code);
        }

        if ($method === 'otp') {
            return $this->verifyIssuedOtp($phone, $enrollment, $code);
        }

        // PIN storage is not shipped yet — fail closed outside testing.
        return false;
    }

    public function assertVerified(?string $token, StudentRecord $enrollment): void
    {
        if ($token === null || $token === '') {
            throw new InvalidArgumentException('verification_required');
        }

        /** @var array{child_public_id?: string}|null $payload */
        $payload = Cache::get($this->tokenCacheKey($token));

        if (!is_array($payload) || ($payload['child_public_id'] ?? null) !== $enrollment->public_id) {
            throw new InvalidArgumentException('verification_required');
        }
    }

    public function guardianIsLinkedToChild(string $phoneE164, StudentRecord $enrollment): bool
    {
        $guardian = User::query()->where('phone', $phoneE164)->first();

        if ($guardian === null || $guardian->parentRecord === null) {
            return false;
        }

        return $guardian->parentRecord->students()
            ->where('users.id', $enrollment->user_id)
            ->exists();
    }

    private function verifyIssuedOtp(string $phone, StudentRecord $enrollment, string $code): bool
    {
        $cacheKey = $this->otpCacheKey($phone, $enrollment);
        $hash = Cache::get($cacheKey);

        if (!is_string($hash) || !Hash::check($code, $hash)) {
            return false;
        }

        Cache::forget($cacheKey);

        return true;
    }

    private function otpCacheKey(string $phoneE164, StudentRecord $enrollment): string
    {
        return 'autom8:lookup-otp:'.hash('sha256', $phoneE164.'|'.$enrollment->public_id);
    }

    private function tokenCacheKey(string $token): string
    {
        return 'autom8:lookup-verification:'.$token;
    }
}
