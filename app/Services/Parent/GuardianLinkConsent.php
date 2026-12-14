<?php

namespace App\Services\Parent;

use App\Enums\GuardianConsentKind;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Read parental consent flags stored on guardian–learner links.
 */
class GuardianLinkConsent
{
    public function has(User $learner, GuardianConsentKind $kind): bool
    {
        $column = match ($kind) {
            GuardianConsentKind::PhotoOnId => 'consent_photo_on_id_at',
            GuardianConsentKind::HealthShare => 'consent_health_share_at',
        };

        return DB::table('parent_record_user')
            ->where('user_id', $learner->getKey())
            ->whereNotNull($column)
            ->exists();
    }
}
