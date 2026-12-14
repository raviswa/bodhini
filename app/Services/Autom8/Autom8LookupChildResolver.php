<?php

namespace App\Services\Autom8;

use App\Models\Organization;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;

class Autom8LookupChildResolver
{
    public function resolve(Organization $organization, TenantWhatsappChannel $channel, string $childPublicId): ?StudentRecord
    {
        $enrollment = StudentRecord::query()
            ->where('public_id', $childPublicId)
            ->whereIn('school_id', $organization->schools()->pluck('id'))
            ->first();

        if ($enrollment === null) {
            return null;
        }

        if ($channel->isOrgDefault()) {
            return $enrollment;
        }

        $campusSchool = School::query()
            ->where('organization_id', $organization->id)
            ->where('public_id', $channel->campus_key)
            ->first();

        if ($campusSchool === null || (int) $enrollment->school_id !== (int) $campusSchool->id) {
            return null;
        }

        return $enrollment;
    }
}
