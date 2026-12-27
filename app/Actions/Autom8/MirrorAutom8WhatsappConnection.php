<?php

namespace App\Actions\Autom8;

use App\Enums\WhatsappChannelStatus;
use App\Enums\WhatsappConnectionState;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\WhatsappConnection;

class MirrorAutom8WhatsappConnection
{
    public function __construct(private EnsureTenantWhatsappChannel $ensureChannel) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function mirror(Organization $organization, array $payload): WhatsappConnection
    {
        $state = WhatsappConnectionState::tryFrom((string) ($payload['state'] ?? ''))
            ?? WhatsappConnectionState::NotStarted;

        $connection = WhatsappConnection::query()->updateOrCreate(
            ['organization_id' => $organization->id],
            [
                'state' => $state,
                'reason' => isset($payload['reason']) ? (string) $payload['reason'] : null,
                'next_step' => isset($payload['next_step']) ? (string) $payload['next_step'] : null,
                'path' => isset($payload['path']) ? (string) $payload['path'] : null,
                'ownership_model' => (string) ($payload['ownership_model'] ?? 'company_owned'),
                'meta_portfolio_id' => isset($payload['meta_portfolio_id']) ? (string) $payload['meta_portfolio_id'] : null,
                'messaging_account_id' => isset($payload['messaging_account_id']) ? (string) $payload['messaging_account_id'] : null,
                'whatsapp_account_id' => isset($payload['whatsapp_account_id']) ? (string) $payload['whatsapp_account_id'] : null,
                'autom8_tenant_id' => isset($payload['autom8_tenant_id']) ? (string) $payload['autom8_tenant_id'] : null,
                'guardian_overlay_enabled' => (bool) ($payload['guardian_overlay_enabled'] ?? false),
                'phone_numbers' => is_array($payload['phone_numbers'] ?? null) ? $payload['phone_numbers'] : [],
                'checklist' => is_array($payload['checklist'] ?? null) ? $payload['checklist'] : [],
                'template_counts' => is_array($payload['template_counts'] ?? null) ? $payload['template_counts'] : [],
                'quality_rating' => isset($payload['quality_rating']) ? (string) $payload['quality_rating'] : null,
                'messaging_limit_tier' => isset($payload['messaging_limit_tier']) ? (string) $payload['messaging_limit_tier'] : null,
                'business_verification_complete' => (bool) ($payload['business_verification_complete'] ?? false),
                'previous_provider_still_routing' => (bool) ($payload['previous_provider_still_routing'] ?? false),
                'test_send_succeeded' => (bool) ($payload['test_send_succeeded'] ?? false),
                'webhook_received' => (bool) ($payload['webhook_received'] ?? false),
                'mirrored_at' => now(),
            ],
        );

        $channelStatus = match ($state) {
            WhatsappConnectionState::Connected => WhatsappChannelStatus::Connected,
            WhatsappConnectionState::Disconnected, WhatsappConnectionState::NotStarted, WhatsappConnectionState::NotLinked => WhatsappChannelStatus::Disconnected,
            WhatsappConnectionState::Restricted, WhatsappConnectionState::QualityFlagged => WhatsappChannelStatus::Degraded,
            default => WhatsappChannelStatus::Pending,
        };

        $disconnected = in_array($state, [
            WhatsappConnectionState::Disconnected,
            WhatsappConnectionState::NotLinked,
            WhatsappConnectionState::NotStarted,
        ], true);

        $phone = $connection->phone_numbers[0] ?? null;
        $keepNumber = !$disconnected && is_array($phone) && (
            $connection->currentDisplayNumber() !== null
            || filled($phone['phone_number_id'] ?? null)
        );

        $branchKeys = [];
        if ($keepNumber) {
            $branchKeys = is_array($phone['branch_keys'] ?? null)
                ? array_values(array_filter(array_map(strval(...), $phone['branch_keys'])))
                : [];

            if ($branchKeys === []) {
                $branchKeys = [TenantWhatsappChannel::ORG_CAMPUS_KEY];
            }

            $this->ensureMappedChannels($organization, $branchKeys);
        }

        $channels = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->get();

        foreach ($channels as $channel) {
            $ownsNumber = $keepNumber && in_array($channel->campus_key, $branchKeys, true);

            $status = $ownsNumber || !$keepNumber
                ? $channelStatus
                : WhatsappChannelStatus::Disconnected;

            $channel->forceFill([
                'status' => $status,
                'quality_rating' => $connection->quality_rating,
                'messaging_limit_tier' => $connection->messaging_limit_tier,
                'waba_id' => $ownsNumber || !$keepNumber
                    ? $connection->messaging_account_id
                    : $channel->waba_id,
                'phone_number_id' => $ownsNumber ? ($phone['phone_number_id'] ?? null) : null,
                'display_phone_number' => $ownsNumber ? ($phone['display_phone_number'] ?? null) : null,
                'marketing_module_enabled' => $status->canSendUtilityMessages()
                    ? true
                    : $channel->marketing_module_enabled,
            ])->save();
        }

        return $connection->refresh();
    }

    /**
     * @param  list<string>  $branchKeys
     */
    private function ensureMappedChannels(Organization $organization, array $branchKeys): void
    {
        foreach ($branchKeys as $branchKey) {
            if ($branchKey === TenantWhatsappChannel::ORG_CAMPUS_KEY) {
                $this->ensureChannel->forOrganizationDefault($organization);

                continue;
            }

            $campus = School::query()
                ->where('organization_id', $organization->id)
                ->where('public_id', $branchKey)
                ->first();

            if ($campus instanceof School) {
                $this->ensureChannel->forCampus($campus);
            }
        }
    }
}
