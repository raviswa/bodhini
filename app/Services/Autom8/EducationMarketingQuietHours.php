<?php

namespace App\Services\Autom8;

use App\Models\Organization;
use Carbon\CarbonInterface;

/**
 * Education marketing stays inside 08:00–21:00 in the organization timezone.
 */
class EducationMarketingQuietHours
{
    public function isQuiet(Organization $organization, ?CarbonInterface $at = null): bool
    {
        $timezone = filled($organization->timezone) ? (string) $organization->timezone : 'Asia/Kolkata';
        $local = ($at ?? now())->timezone($timezone);
        $hour = (int) $local->format('G');

        return $hour >= 21 || $hour < 8;
    }
}
