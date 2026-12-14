<?php

namespace App\Contracts\Autom8;

use App\Services\Autom8\Autom8QueuedPartnerEventResult;

interface Autom8Client
{
    public function postPartnerEvent(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): Autom8QueuedPartnerEventResult;
}
