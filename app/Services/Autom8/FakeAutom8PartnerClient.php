<?php

namespace App\Services\Autom8;

use App\Contracts\Autom8\Autom8PartnerClient;
use Illuminate\Support\Str;

/**
 * Deterministic Autom8 partner API for tests and local dev.
 */
class FakeAutom8PartnerClient implements Autom8PartnerClient
{
    /** @var array<string, array{state: string, claimed: bool, org?: string}> */
    public array $sessions = [];

    /** @var array<string, array<string, mixed>> */
    public array $connections = [];

    /** @var array<string, true> */
    public array $optedOut = [];

    /** @var array<string, list<array{phone_e164: string, status: string, source: string|null, captured_at: string|null}>> */
    public array $contacts = [];

    /** @var array<string, array<string, mixed>|null> */
    public array $announcementTemplates = [];

    public function createConnectSession(string $bodyJson, string $idempotencyKey, string $correlationId): array
    {
        /** @var array{state: string, external_org_id?: string, path?: string, ownership_model?: string} $payload */
        $payload = json_decode($bodyJson, true, flags: JSON_THROW_ON_ERROR);

        $sessionId = (string) Str::ulid();
        $orgId = (string) ($payload['external_org_id'] ?? '');
        $this->sessions[$sessionId] = ['state' => $payload['state'], 'claimed' => false, 'org' => $orgId];
        $this->connections[$orgId] = [
            'external_org_id' => $orgId,
            'state' => 'signup_in_progress',
            'reason' => null,
            'next_step' => 'Finish Meta signup, then wait for a test send and a webhook.',
            'path' => (string) ($payload['path'] ?? 'A'),
            'ownership_model' => (string) ($payload['ownership_model'] ?? 'company_owned'),
            'phone_numbers' => [],
            'checklist' => [],
            'template_counts' => ['approved' => 0, 'pending' => 0, 'rejected' => 0],
            'business_verification_complete' => false,
            'test_send_succeeded' => false,
            'webhook_received' => false,
        ];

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

    public function getConnection(string $externalOrgId, string $correlationId): array
    {
        return $this->connections[$externalOrgId] ?? [
            'external_org_id' => $externalOrgId,
            'state' => 'not_linked',
            'reason' => null,
            'next_step' => null,
            'path' => null,
            'ownership_model' => 'company_owned',
            'phone_numbers' => [],
            'checklist' => [],
            'template_counts' => ['approved' => 0, 'pending' => 0, 'rejected' => 0],
            'business_verification_complete' => false,
            'test_send_succeeded' => false,
            'webhook_received' => false,
        ];
    }

    public function linkExistingConnection(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        /** @var array{autom8_tenant_id?: string} $payload */
        $payload = json_decode($bodyJson, true, flags: JSON_THROW_ON_ERROR);

        $this->connections[$externalOrgId] = [
            'external_org_id' => $externalOrgId,
            'state' => 'signup_in_progress',
            'reason' => null,
            'next_step' => 'Existing Autom8 number linked. Connected only after a real test send and a received webhook.',
            'path' => 'link_existing',
            'ownership_model' => 'company_owned',
            'messaging_account_id' => 'waba-linked',
            'whatsapp_account_id' => 'waba-linked',
            'autom8_tenant_id' => (string) ($payload['autom8_tenant_id'] ?? ''),
            'phone_numbers' => [[
                'phone_number_id' => 'phone-linked',
                'display_phone_number' => '918248261386',
                'branch_keys' => ['org'],
            ]],
            'checklist' => [],
            'template_counts' => ['approved' => 0, 'pending' => 0, 'rejected' => 0],
            'business_verification_complete' => false,
            'test_send_succeeded' => false,
            'webhook_received' => false,
            'linked' => true,
        ];

        return [
            'connection' => $this->connections[$externalOrgId],
            'credentials' => [
                'workspace_id' => (string) Str::ulid(),
                'channel_id' => (string) Str::ulid(),
                'webhook_channel_uuid' => (string) Str::uuid(),
                'api_key' => 'a8k_fake_'.Str::random(24),
                'webhook_secret' => 'whsec_'.Str::random(32),
                'webhook_secret_id' => 'whsecid_'.Str::random(8),
            ],
        ];
    }

    public function listLinkedContacts(string $externalOrgId, string $correlationId): array
    {
        return $this->contacts[$externalOrgId] ?? [];
    }

    public function captureMarketingConsent(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): void {
        /** @var array{phone_e164?: string} $payload */
        $payload = json_decode($bodyJson, true, flags: JSON_THROW_ON_ERROR);
        $key = $externalOrgId.'|'.(string) ($payload['phone_e164'] ?? '');

        if (isset($this->optedOut[$key])) {
            throw new \RuntimeException('opt_out_cannot_be_overridden');
        }
    }

    public function disconnectConnection(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $this->connections[$externalOrgId] = [
            ...$this->getConnection($externalOrgId, $correlationId),
            'state' => 'disconnected',
            'phone_numbers' => [],
            'next_step' => 'Autom8 access is removed. The school still owns the Messaging account.',
        ];

        return [
            'connection' => $this->connections[$externalOrgId],
            'export' => ['waba_deleted' => false, 'templates' => [], 'opt_outs' => []],
        ];
    }

    public function testSendConnection(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $connection = $this->getConnection($externalOrgId, $correlationId);
        $connection['test_send_succeeded'] = true;
        $connection['next_step'] = 'Wait for Autom8 to receive a WhatsApp webhook for this number.';
        if (($connection['webhook_received'] ?? false) === true) {
            $connection['state'] = 'connected';
            $connection['next_step'] = null;
        }
        $this->connections[$externalOrgId] = $connection;

        return $connection;
    }

    public function listConnectionTemplates(string $externalOrgId, string $correlationId): array
    {
        $announcement = $this->announcementTemplates[$externalOrgId] ?? null;

        return [
            'templates' => [],
            'meta_templates' => $announcement === null ? [] : [$announcement],
            'graph_checked' => true,
            'announcement' => $announcement,
            'correlation_id' => $correlationId,
        ];
    }

    public function createAnnouncementMarketingTemplate(
        string $externalOrgId,
        string $idempotencyKey,
        string $correlationId,
    ): array {
        $existing = $this->announcementTemplates[$externalOrgId] ?? null;

        if ($existing !== null) {
            return [
                'created' => false,
                'announcement' => $existing,
                'graph_checked' => true,
                'correlation_id' => $correlationId,
            ];
        }

        $announcement = [
            'name' => 'announcement_broadcast',
            'language' => 'en',
            'status' => 'pending',
            'category' => 'marketing',
            'rejected_reason' => null,
        ];
        $this->announcementTemplates[$externalOrgId] = $announcement;

        return [
            'created' => true,
            'announcement' => $announcement,
            'graph_checked' => true,
            'correlation_id' => $correlationId,
        ];
    }
}
