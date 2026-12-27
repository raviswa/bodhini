<?php

namespace App\Services\Autom8;

use App\Contracts\Autom8\Autom8PartnerClient;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpAutom8PartnerClient implements Autom8PartnerClient
{
    public function __construct(private Autom8PartnerRequestSigner $signer) {}

    public function createConnectSession(string $bodyJson, string $idempotencyKey, string $correlationId): array
    {
        $path = '/v1/partner/connect-sessions';
        $signed = $this->signer->sign('POST', $path, $bodyJson, $correlationId);

        $response = $this->http()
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

        $response = $this->http()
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

    public function getConnection(string $externalOrgId, string $correlationId): array
    {
        $path = '/v1/partner/connections/'.$externalOrgId;
        $signed = $this->signer->sign('GET', $path, '', $correlationId);

        $response = $this->http()
            ->withHeaders($signed['headers'])
            ->get($path);

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 connection lookup failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return $data;
    }

    public function linkExistingConnection(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $path = '/v1/partner/connections/'.$externalOrgId.'/link-existing';
        $signed = $this->signer->sign('POST', $path, $bodyJson, $correlationId);

        $response = $this->http()
            ->withHeaders([
                ...$signed['headers'],
                'Idempotency-Key' => $idempotencyKey,
            ])
            ->withBody($bodyJson, 'application/json')
            ->post($path);

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 link existing failed: '.$response->status());
        }

        /** @var array{connection?: array<string, mixed>, credentials?: array<string, mixed>|null} $data */
        $data = $response->json();

        return [
            'connection' => $data['connection'] ?? [],
            'credentials' => $data['credentials'] ?? null,
        ];
    }

    public function listLinkedContacts(string $externalOrgId, string $correlationId): array
    {
        $path = '/v1/partner/connections/'.$externalOrgId.'/contacts';
        $signed = $this->signer->sign('GET', $path, '', $correlationId);

        $response = $this->http()
            ->withHeaders($signed['headers'])
            ->get($path);

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 contact export failed: '.$response->status());
        }

        /** @var list<array{phone_e164: string, status: string, source: string|null, captured_at: string|null}> $contacts */
        $contacts = $response->json('contacts') ?? [];

        return $contacts;
    }

    public function captureMarketingConsent(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): void {
        $path = '/v1/partner/connections/'.$externalOrgId.'/consent';
        $signed = $this->signer->sign('POST', $path, $bodyJson, $correlationId);

        $response = $this->http()
            ->withHeaders([
                ...$signed['headers'],
                'Idempotency-Key' => $idempotencyKey,
            ])
            ->withBody($bodyJson, 'application/json')
            ->post($path);

        if ($response->status() === 409) {
            throw new RuntimeException('opt_out_cannot_be_overridden');
        }

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 consent capture failed: '.$response->status());
        }
    }

    public function disconnectConnection(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $path = '/v1/partner/connections/'.$externalOrgId.'/disconnect';
        $signed = $this->signer->sign('POST', $path, $bodyJson, $correlationId);

        $response = $this->http()
            ->withHeaders([
                ...$signed['headers'],
                'Idempotency-Key' => $idempotencyKey,
            ])
            ->withBody($bodyJson, 'application/json')
            ->post($path);

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 disconnect failed: '.$response->status());
        }

        /** @var array{connection?: array<string, mixed>, export?: array<string, mixed>} $data */
        $data = $response->json();

        return [
            'connection' => $data['connection'] ?? [],
            'export' => $data['export'] ?? [],
        ];
    }

    public function testSendConnection(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $path = '/v1/partner/connections/'.$externalOrgId.'/test-send';
        $signed = $this->signer->sign('POST', $path, $bodyJson, $correlationId);

        $response = $this->http(20)
            ->withHeaders([
                ...$signed['headers'],
                'Idempotency-Key' => $idempotencyKey,
            ])
            ->withBody($bodyJson, 'application/json')
            ->post($path);

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 test send failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return $data;
    }

    public function listConnectionTemplates(string $externalOrgId, string $correlationId): array
    {
        $path = '/v1/partner/connections/'.$externalOrgId.'/templates';
        $signed = $this->signer->sign('GET', $path, '', $correlationId);

        $response = $this->http()
            ->withHeaders($signed['headers'])
            ->get($path);

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 template lookup failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function createAnnouncementMarketingTemplate(
        string $externalOrgId,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $path = '/v1/partner/connections/'.$externalOrgId.'/templates';
        $bodyJson = '{}';
        $signed = $this->signer->sign('POST', $path, $bodyJson, $correlationId);

        $response = $this->http(20)
            ->withHeaders([
                ...$signed['headers'],
                'Idempotency-Key' => $idempotencyKey,
            ])
            ->withBody($bodyJson, 'application/json')
            ->post($path);

        if (!$response->successful()) {
            throw new RuntimeException('Autom8 template submit failed: '.$response->status());
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    private function http(int $timeoutSeconds = 10): PendingRequest
    {
        return Http::baseUrl((string) config('autom8.api_base_url'))
            ->timeout($timeoutSeconds)
            ->connectTimeout(3);
    }
}
