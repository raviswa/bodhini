<?php

namespace App\Services\Autom8;

readonly class Autom8AudienceReplaceResult
{
    public function __construct(
        public string $audienceId,
        public int $contactCount,
        public string $correlationId,
    ) {}
}
