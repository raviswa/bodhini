<?php

namespace App\Services\Autom8;

use App\Contracts\Autom8\Autom8Client;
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
}
