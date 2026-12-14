<?php

namespace App\Services\Autom8;

use App\Contracts\Autom8\Autom8PartnerClient;
use Illuminate\Support\Str;

/**
 * Deterministic Autom8 partner API for tests and local dev.
 */
class FakeAutom8PartnerClient implements Autom8PartnerClient
{
    /** @var array<string, array{state: string, claimed: bool}> */
    public array $sessions = [];

    public function createConnectSession(string $bodyJson, string $idempotencyKey, string $correlationId): array
    {
        /** @var array{state: string} $payload */
        $payload = json_decode($bodyJson, true, flags: JSON_THROW_ON_ERROR);

        $sessionId = (string) Str::ulid();
        $this->sessions[$sessionId] = ['state' => $payload['state'], 'claimed' => false];

        return [
            'connect_session_id' => $sessionId,
            'expires_at' => now()->addMinutes(10)->toIso8601String(),
            'connect_url' => 'https://app.autom8.works/connect/'.bin2hex(random_bytes(16)),
        ];
    }

    public function claimConnectSession(
        string $connectSessionId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        if (!isset($this->sessions[$connectSessionId])) {
            throw new \RuntimeException('session_not_found');
        }

        if ($this->sessions[$connectSessionId]['claimed']) {
            throw new \RuntimeException('claim_already_used');
        }

        /** @var array{state: string} $payload */
        $payload = json_decode($bodyJson, true, flags: JSON_THROW_ON_ERROR);

        if ($payload['state'] !== $this->sessions[$connectSessionId]['state']) {
            throw new \RuntimeException('state_mismatch');
        }

        $this->sessions[$connectSessionId]['claimed'] = true;

        return [
            'workspace_id' => (string) Str::ulid(),
            'channel_id' => (string) Str::ulid(),
            'webhook_channel_uuid' => (string) Str::uuid(),
            'api_key' => 'a8k_fake_'.Str::random(24),
            'webhook_secret' => 'whsec_'.Str::random(32),
            'webhook_secret_id' => 'whsecid_'.Str::random(8),
        ];
    }
}
