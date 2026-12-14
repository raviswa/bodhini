<?php

namespace App\Actions\Autom8;

use App\Enums\WhatsappChannelStatus;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;

/**
 * Ensure a channel row exists for an org default or campus override.
 */
class EnsureTenantWhatsappChannel
{
    public function forOrganizationDefault(Organization $organization): TenantWhatsappChannel
    {
        return TenantWhatsappChannel::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'campus_key' => TenantWhatsappChannel::ORG_CAMPUS_KEY,
            ],
            [
                'school_id' => null,
                'status' => WhatsappChannelStatus::Disconnected,
            ],
        );
    }

    public function forCampus(School $campus): TenantWhatsappChannel
    {
        return TenantWhatsappChannel::query()->firstOrCreate(
            [
                'organization_id' => $campus->organization_id,
                'campus_key' => TenantWhatsappChannel::campusKeyForSchool($campus),
            ],
            [
                'school_id' => $campus->id,
                'status' => WhatsappChannelStatus::Disconnected,
            ],
        );
    }
}
