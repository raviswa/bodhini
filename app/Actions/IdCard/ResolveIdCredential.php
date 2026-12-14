<?php

namespace App\Actions\IdCard;

use App\Enums\IdCredentialStatus;
use App\Models\IdCredential;
use App\Services\IdCard\IdCredentialToken;

/**
 * Resolve a scanned or typed token to an active credential in a campus.
 */
class ResolveIdCredential
{
    public function __construct(private IdCredentialToken $tokens) {}

    public function resolve(string $token, ?int $schoolId = null): ?IdCredential
    {
        $query = IdCredential::query()
            ->where('token_hash', $this->tokens->hash($token))
            ->where('status', IdCredentialStatus::Active);

        if ($schoolId !== null) {
            $query->where('school_id', $schoolId);
        }

        return $query->first();
    }
}
