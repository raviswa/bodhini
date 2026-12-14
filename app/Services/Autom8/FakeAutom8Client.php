<?php

namespace App\Services\Autom8;

use App\Contracts\Autom8\Autom8Client;
use Illuminate\Support\Str;

/**
 * In-memory Autom8 channel API for tests and local dev.
 */
class FakeAutom8Client implements Autom8Client
{
    /** @var array<string, array{body_hash: string, result: Autom8QueuedPartnerEventResult}> */
    public array $eventsByIdempotencyKey = [];

    public function postPartnerEvent(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): Autom8QueuedPartnerEventResult {
        $bodyHash = hash('sha256', $bodyJson);

        if (isset($this->eventsByIdempotencyKey[$idempotencyKey])) {
            $stored = $this->eventsByIdempotencyKey[$idempotencyKey];

            if ($stored['body_hash'] !== $bodyHash) {
                throw new Autom8PartnerEventConflictException('idempotency_conflict');
            }

            return new Autom8QueuedPartnerEventResult(
                messageId: $stored['result']->messageId,
                channelId: $stored['result']->channelId,
                correlationId: $stored['result']->correlationId,
                idempotentReplay: true,
            );
        }

        $result = new Autom8QueuedPartnerEventResult(
            messageId: (string) Str::ulid(),
            channelId: (string) Str::ulid(),
            correlationId: $correlationId,
            idempotentReplay: false,
        );

        $this->eventsByIdempotencyKey[$idempotencyKey] = [
            'body_hash' => $bodyHash,
            'result' => $result,
        ];

        return $result;
    }
}
