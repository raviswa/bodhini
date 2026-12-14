<?php

namespace App\Services\Autom8;

readonly class Autom8MarketingSessionResult
{
    public function __construct(
        public string $marketingUrl,
        public string $expiresAt,
        public string $correlationId,
    ) {}
}
