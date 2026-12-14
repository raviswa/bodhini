<?php

namespace App\Services\Autom8;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing opt-in gate until guardian_marketing_consents ships in Phase 6.
 */
class Autom8MarketingConsentChecker
{
    public function hasMarketingOptIn(int $organizationId, string $recipientE164): bool
    {
        if (!Schema::hasTable('guardian_marketing_consents')) {
            return false;
        }

        return DB::table('guardian_marketing_consents')
            ->where('organization_id', $organizationId)
            ->where('phone_e164', $recipientE164)
            ->whereNull('opted_out_at')
            ->whereNotNull('opted_in_at')
            ->exists();
    }
}
