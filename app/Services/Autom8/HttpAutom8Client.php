<?php

namespace App\Services\Autom8;

use App\Contracts\Autom8\Autom8Client;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpAutom8Client implements Autom8Client
{
    public function postPartnerEvent(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): Autom8QueuedPartnerEventResult {
        $path = '/v1/partner/events';

        $response = Http::baseUrl((string) config('autom8.api_base_url'))
            ->withToken($apiKey)
            ->withHeaders([
                'Idempotency-Key' => $idempotencyKey,
                'X-Correlation-Id' => $correlationId,
                'Content-Type' => 'application/json; charset=utf-8',
            ])
            ->withBody($bodyJson, 'application/json')
            ->post($path);

        if ($response->status() === 409) {
            throw new Autom8PartnerEventConflictException('Autom8 idempotency_conflict');
        }

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 partner event failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();
        $replayed = strtolower((string) $response->header('Idempotent-Replayed')) === 'true';

        return new Autom8QueuedPartnerEventResult(
            messageId: (string) ($data['message_id'] ?? ''),
            channelId: (string) ($data['channel_id'] ?? ''),
            correlationId: (string) ($data['correlation_id'] ?? $correlationId),
            idempotentReplay: $replayed,
        );
    }

    public function replaceAudience(
        string $apiKey,
        string $audienceId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): Autom8AudienceReplaceResult {
        $path = '/v1/partner/audiences/'.$audienceId;

        $response = $this->channelRequest($apiKey, $idempotencyKey, $correlationId)
            ->withBody($bodyJson, 'application/json')
            ->put($path);

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 audience sync failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return new Autom8AudienceReplaceResult(
            audienceId: (string) ($data['audience_id'] ?? $audienceId),
            contactCount: (int) ($data['contact_count'] ?? 0),
            correlationId: (string) ($data['correlation_id'] ?? $correlationId),
        );
    }

    public function putTemplateBinding(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $response = $this->channelRequest($apiKey, $idempotencyKey, $correlationId)
            ->withBody($bodyJson, 'application/json')
            ->put('/v1/partner/template-bindings');

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 template binding failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function putState(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $response = $this->channelRequest($apiKey, $idempotencyKey, $correlationId)
            ->withBody($bodyJson, 'application/json')
            ->put('/v1/partner/state');

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 state push failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function postSessionMessage(
        string $apiKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $response = $this->channelRequest($apiKey, $idempotencyKey, $correlationId)
            ->withBody($bodyJson, 'application/json')
            ->post('/v1/partner/session-messages');

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 session message failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function putKnowledgeBase(
        string $apiKey,
        string $campusKey,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $response = $this->channelRequest($apiKey, $idempotencyKey, $correlationId)
            ->withBody($bodyJson, 'application/json')
            ->put('/v1/partner/knowledge-base/'.rawurlencode($campusKey));

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 knowledge base sync failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function fetchUsage(
        string $apiKey,
        string $fromDate,
        string $toDate,
        ?string $campusKey,
        string $correlationId,
    ): array {
        $query = http_build_query(array_filter([
            'from' => $fromDate,
            'to' => $toDate,
            'campus_key' => $campusKey,
        ], static fn ($value): bool => $value !== null && $value !== ''));

        $path = '/v1/partner/usage?'.$query;

        $response = Http::baseUrl((string) config('autom8.api_base_url'))
            ->withToken($apiKey)
            ->withHeaders(['X-Correlation-Id' => $correlationId])
            ->get($path);

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 usage fetch failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return $data;
    }

    private function channelRequest(string $apiKey, string $idempotencyKey, string $correlationId): PendingRequest
    {
        return Http::baseUrl((string) config('autom8.api_base_url'))
            ->withToken($apiKey)
            ->withHeaders([
                'Idempotency-Key' => $idempotencyKey,
                'X-Correlation-Id' => $correlationId,
                'Content-Type' => 'application/json; charset=utf-8',
            ]);
    }
}
