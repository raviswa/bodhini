<?php

namespace App\Actions\ParentApi;

use App\Enums\Role;
use App\Models\User;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class VerifyParentOtp
{
    public function __construct(
        private ParentApiPhone $phones,
        private RequestParentOtp $otpRequests,
    ) {}

    /**
     * @return array{token: string, token_type: string}
     */
    public function verify(string $phone, string $code): array
    {
        $normalized = $this->phones->normalize($phone);

        if ($normalized === '') {
            throw new NotFoundHttpException;
        }

        $cacheKey = $this->otpRequests->cacheKey($normalized);
        $hash = Cache::get($cacheKey);

        if (!is_string($hash) || !Hash::check($code, $hash)) {
            throw new AccessDeniedHttpException('Invalid or expired code.');
        }

        Cache::forget($cacheKey);

        $guardian = User::query()
            ->where('phone', $normalized)
            ->whereHas('roles', fn ($query) => $query->where('name', Role::Parent->value))
            ->whereHas('parentRecord')
            ->first();

        if ($guardian === null) {
            throw new NotFoundHttpException;
        }

        $abilities = config('bodhini-parent-api.token_abilities', ['parent-api']);
        $token = $guardian->createToken(
            (string) config('bodhini-parent-api.token_name'),
            $abilities,
        );

        return [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ];
    }
}
