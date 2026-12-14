<?php

namespace App\Services\Autom8;

use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;

/**
 * Resolve which Autom8 channel should send or receive for an organization campus.
 */
class TenantWhatsappChannelResolver
{
    public function forCampus(Organization $organization, School $campus): ?TenantWhatsappChannel
    {
        if ((int) $campus->organization_id !== (int) $organization->id) {
            return null;
        }

        $campusChannel = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->where('campus_key', TenantWhatsappChannel::campusKeyForSchool($campus))
            ->first();

        if ($campusChannel?->canSendMessages()) {
            return $campusChannel;
        }

        return $this->organizationDefault($organization);
    }

    public function organizationDefault(Organization $organization): ?TenantWhatsappChannel
    {
        $channel = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->where('campus_key', TenantWhatsappChannel::ORG_CAMPUS_KEY)
            ->first();

        if ($channel?->canSendMessages()) {
            return $channel;
        }

        return null;
    }

    public function findByWebhookUuid(string $uuid): ?TenantWhatsappChannel
    {
        return TenantWhatsappChannel::query()
            ->where('webhook_channel_uuid', $uuid)
            ->first();
    }
}
