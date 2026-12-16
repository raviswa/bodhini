<?php

namespace App\Services\Autom8;

use App\Models\GuardianMarketingConsent;

class Autom8MarketingConsentChecker
{
    public function hasMarketingOptIn(int $organizationId, string $recipientE164): bool
    {
        $record = GuardianMarketingConsent::query()
            ->where('organization_id', $organizationId)
            ->where('phone_e164', $recipientE164)
            ->first();

        return $record !== null && $record->hasMarketingOptIn();
    }

    /**
     * Whether the guardian told us to stop messaging them.
     */
    public function isOptedOut(int $organizationId, string $recipientE164): bool
    {
        return GuardianMarketingConsent::query()
            ->where('organization_id', $organizationId)
            ->where('phone_e164', $recipientE164)
            ->whereNotNull('opted_out_at')
            ->exists();
    }
}
