<?php

namespace App\Actions\ParentApi;

use App\Enums\Role;
use App\Models\User;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RequestParentOtp
{
    public function __construct(private ParentApiPhone $phones) {}

    /**
     * @return array{expires_in: int}
     */
    public function request(string $phone): array
    {
        $normalized = $this->phones->normalize($phone);

        if ($normalized === '') {
            throw new NotFoundHttpException;
        }

        $guardian = User::query()
            ->where('phone', $normalized)
            ->whereHas('roles', fn ($query) => $query->where('name', Role::Parent->value))
            ->whereHas('parentRecord')
            ->first();

        if ($guardian === null) {
            throw new NotFoundHttpException;
        }

        $code = app()->environment('testing')
            ? (string) config('bodhini-parent-api.testing_otp')
            : (string) random_int(100000, 999999);

        $ttl = (int) config('bodhini-parent-api.otp_ttl_seconds');

        Cache::put($this->cacheKey($normalized), Hash::make($code), $ttl);

        if (!app()->environment('testing') && !app()->isProduction()) {
            logger()->info('Parent API OTP issued', [
                'phone' => Str::mask($normalized, '*', 4, -2),
                'code' => $code,
            ]);
        }

        return ['expires_in' => $ttl];
    }

    public function cacheKey(string $normalizedPhone): string
    {
        return 'parent-api:otp:'.hash('sha256', $normalizedPhone);
    }
}
