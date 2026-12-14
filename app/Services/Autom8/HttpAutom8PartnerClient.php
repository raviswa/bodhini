<?php

namespace App\Services\Autom8;

use App\Contracts\Autom8\Autom8PartnerClient;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpAutom8PartnerClient implements Autom8PartnerClient
{
    public function __construct(private Autom8PartnerRequestSigner $signer) {}

    public function createConnectSession(string $bodyJson, string $idempotencyKey, string $correlationId): array
    {
        $path = '/v1/partner/connect-sessions';
        $signed = $this->signer->sign('POST', $path, $bodyJson, $correlationId);

        $response = Http::baseUrl((string) config('autom8.api_base_url'))
            ->withHeaders([
                ...$signed['headers'],
                'Idempotency-Key' => $idempotencyKey,
            ])
            ->withBody($bodyJson, 'application/json')
            ->post($path);

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 connect session failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return [
            'connect_session_id' => (string) $data['connect_session_id'],
            'expires_at' => (string) $data['expires_at'],
            'connect_url' => (string) $data['connect_url'],
        ];
    }

    public function claimConnectSession(
        string $connectSessionId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $path = '/v1/partner/connect-sessions/'.$connectSessionId.'/claim';
        $signed = $this->signer->sign('POST', $path, $bodyJson, $correlationId);

        $response = Http::baseUrl((string) config('autom8.api_base_url'))
            ->withHeaders([
                ...$signed['headers'],
                'Idempotency-Key' => $idempotencyKey,
            ])
            ->withBody($bodyJson, 'application/json')
            ->post($path);

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 claim failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return [
            'workspace_id' => (string) $data['workspace_id'],
            'channel_id' => (string) $data['channel_id'],
            'webhook_channel_uuid' => (string) $data['webhook_channel_uuid'],
            'api_key' => (string) $data['api_key'],
            'webhook_secret' => (string) $data['webhook_secret'],
            'webhook_secret_id' => (string) $data['webhook_secret_id'],
        ];
    }
}
