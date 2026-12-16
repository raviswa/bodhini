<?php

namespace App\Contracts\Autom8;

use App\Services\Autom8\Autom8AudienceReplaceResult;
use App\Services\Autom8\Autom8MarketingSessionResult;
use App\Services\Autom8\Autom8QueuedPartnerEventResult;

interface Autom8Client
{
    public function postPartnerEvent(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): Autom8QueuedPartnerEventResult;

    public function replaceAudience(
        string $apiKey,
        string $audienceId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): Autom8AudienceReplaceResult;

    public function createMarketingSession(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): Autom8MarketingSessionResult;

    /**
     * Post a staff reply into a WhatsApp session that was handed off.
     *
     * @return array<string, mixed>
     */
    public function postSessionMessage(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array;

    /**
     * Replace the FAQ the WhatsApp assistant answers from for one campus.
     *
     * @return array<string, mixed>
     */
    public function putKnowledgeBase(
        string $apiKey,
        string $campusKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array;

    /**
     * @return array<string, mixed>
     */
    public function fetchUsage(
        string $apiKey,
        string $fromDate,
        string $toDate,
        ?string $campusKey,
        string $correlationId,
    ): array;
}
