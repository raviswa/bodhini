<?php

namespace App\Enums;

/**
 * Parental consent recorded on a guardian–learner link.
 */
enum GuardianConsentKind: string
{
    case PhotoOnId = 'photo_on_id';
    case HealthShare = 'health_share';
}
