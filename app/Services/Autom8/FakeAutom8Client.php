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

    /** @var array<string, list<array<string, mixed>>> */
    public array $audiencesById = [];

    /** @var list<array<string, mixed>> */
    public array $templateBindings = [];

    /** @var list<array<string, mixed>> */
    public array $statePushes = [];

    /** @var list<array<string, mixed>> */
    public array $sessionMessages = [];

    /** @var array{campus_key: string, body: array<string, mixed>}|null */
    public ?array $lastKnowledgeBasePush = null;

    public ?\RuntimeException $knowledgeBaseFailure = null;

    /** @var array<string, mixed> */
    public array $lastUsageReport = [];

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

    public function replaceAudience(
        string $apiKey,
        string $audienceId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): Autom8AudienceReplaceResult {
        /** @var array{channel_id: string, contacts: list<array<string, mixed>>} $payload */
        $payload = json_decode($bodyJson, true, flags: JSON_THROW_ON_ERROR);

        $this->audiencesById[$audienceId] = $payload['contacts'];

        return new Autom8AudienceReplaceResult(
            audienceId: $audienceId,
            contactCount: count($payload['contacts']),
            correlationId: $correlationId,
        );
    }

    public function putTemplateBinding(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        /** @var array<string, mixed> $payload */
        $payload = json_decode($bodyJson, true, flags: JSON_THROW_ON_ERROR);
        $this->templateBindings[] = $payload;

        return [
            ...$payload,
            'correlation_id' => $correlationId,
        ];
    }

    public function putState(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        /** @var array<string, mixed> $payload */
        $payload = json_decode($bodyJson, true, flags: JSON_THROW_ON_ERROR);

        $this->statePushes[] = $payload;

        return [
            'ignored' => false,
            'sequence' => $payload['sequence'] ?? 1,
            'correlation_id' => $correlationId,
        ];
    }

    public function postSessionMessage(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        /** @var array<string, mixed> $payload */
        $payload = json_decode($bodyJson, true, flags: JSON_THROW_ON_ERROR);

        $this->sessionMessages[] = $payload;

        return [
            'message_id' => (string) Str::ulid(),
            'correlation_id' => $correlationId,
        ];
    }

    public function putKnowledgeBase(
        string $apiKey,
        string $campusKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        if ($this->knowledgeBaseFailure !== null) {
            throw $this->knowledgeBaseFailure;
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode($bodyJson, true, flags: JSON_THROW_ON_ERROR);

        $this->lastKnowledgeBasePush = [
            'campus_key' => $campusKey,
            'body' => $payload,
        ];

        return [
            'campus_key' => $campusKey,
            'correlation_id' => $correlationId,
        ];
    }

    public function fetchUsage(
        string $apiKey,
        string $fromDate,
        string $toDate,
        ?string $campusKey,
        string $correlationId,
    ): array {
        if ($this->lastUsageReport !== []) {
            return $this->lastUsageReport;
        }

        return [
            'from' => $fromDate,
            'to' => $toDate,
            'rows' => [
                [
                    'channel_id' => (string) Str::ulid(),
                    'campus_key' => $campusKey ?? 'org',
                    'marketing' => 3,
                    'utility' => 12,
                    'authentication' => 0,
                    'service' => 1,
                    'failed' => 0,
                    'free_service' => 1,
                ],
            ],
        ];
    }
}
