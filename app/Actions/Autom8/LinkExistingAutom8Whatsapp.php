<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\AuditAction;
use App\Enums\WhatsappChannelStatus;
use App\Models\Organization;
use App\Models\WhatsappConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LinkExistingAutom8Whatsapp
{
    public function __construct(
        private Autom8PartnerClient $partnerClient,
        private EnsureTenantWhatsappChannel $ensureChannel,
        private MirrorAutom8WhatsappConnection $mirror,
        private RecordAuditEvent $audit,
    ) {}

    public function link(Organization $organization, string $autom8TenantId): WhatsappConnection
    {
        $result = $this->partnerClient->linkExistingConnection(
            (string) $organization->public_id,
            json_encode([
                'autom8_tenant_id' => $autom8TenantId,
            ], JSON_THROW_ON_ERROR),
            (string) Str::ulid(),
            (string) Str::ulid(),
        );

        return DB::transaction(function () use ($organization, $autom8TenantId, $result): WhatsappConnection {
            $connection = $this->mirror->mirror($organization, $result['connection']);
            $connection->forceFill([
                'autom8_tenant_id' => $autom8TenantId,
                'guardian_overlay_enabled' => false,
            ])->save();

            $channel = $this->ensureChannel->forOrganizationDefault($organization);
            $credentials = $result['credentials'];

            $channelUpdates = [
                'waba_id' => $connection->messaging_account_id,
                'phone_number_id' => $connection->phone_numbers[0]['phone_number_id'] ?? null,
                'display_phone_number' => $connection->phone_numbers[0]['display_phone_number'] ?? null,
                'status' => WhatsappChannelStatus::Pending,
                'connected_at' => null,
            ];

            if (is_array($credentials) && isset($credentials['api_key'])) {
                $apiKey = (string) $credentials['api_key'];
                $channelUpdates = [
                    ...$channelUpdates,
                    'webhook_channel_uuid' => (string) $credentials['webhook_channel_uuid'],
                    'autom8_workspace_id' => (string) $credentials['workspace_id'],
                    'autom8_channel_id' => (string) $credentials['channel_id'],
                    'api_key' => $apiKey,
                    'api_key_prefix' => str_starts_with($apiKey, 'a8k_') ? substr($apiKey, 0, 12) : 'unknown',
                    'webhook_secret_primary' => (string) $credentials['webhook_secret'],
                    'webhook_secret_id' => (string) $credentials['webhook_secret_id'],
                    'webhook_secret_primary_version' => 1,
                ];
            }

            $channel->forceFill($channelUpdates)->save();

            $this->audit->record(
                AuditAction::WhatsappExistingConnectionLinked,
                $connection,
                [
                    'autom8_tenant_id' => $autom8TenantId,
                    'state' => $connection->state->value,
                ],
            );

            return $connection->refresh();
        });
    }
}
