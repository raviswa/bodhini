<?php

namespace App\Services\Autom8;

use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;

class Autom8CampusKeyResolver
{
    public function schoolForCampusKey(Organization $organization, string $campusKey): ?School
    {
        if ($campusKey === TenantWhatsappChannel::ORG_CAMPUS_KEY) {
            return School::query()
                ->where('organization_id', $organization->id)
                ->orderBy('id')
                ->first();
        }

        return School::query()
            ->where('organization_id', $organization->id)
            ->where('public_id', $campusKey)
            ->first();
    }
}
