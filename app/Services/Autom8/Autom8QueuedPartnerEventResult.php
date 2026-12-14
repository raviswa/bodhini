<?php

namespace App\Services\Autom8;

readonly class Autom8QueuedPartnerEventResult
{
    public function __construct(
        public string $messageId,
        public string $channelId,
        public string $correlationId,
        public bool $idempotentReplay,
    ) {}
}
