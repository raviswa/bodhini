<?php

namespace App\Actions\Autom8;

use App\Models\GuardianMarketingConsent;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Str;

class RecordGuardianMarketingConsent
{
    public function recordOptIn(
        Organization $organization,
        string $phoneE164,
        string $source,
        ?User $user = null,
    ): GuardianMarketingConsent {
        return GuardianMarketingConsent::query()->updateOrCreate(
            [
                'organization_id' => $organization->id,
                'phone_e164' => $phoneE164,
            ],
            [
                'user_id' => $user?->id,
                'opted_in_at' => now(),
                'opted_out_at' => null,
                'source' => $source,
                'consent_ref' => (string) Str::ulid(),
            ],
        );
    }

    public function recordOptOut(Organization $organization, string $phoneE164, string $scope): GuardianMarketingConsent
    {
        $record = GuardianMarketingConsent::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'phone_e164' => $phoneE164,
            ],
            [
                'opted_in_at' => null,
            ],
        );

        if ($scope === 'all' || $scope === 'marketing') {
            $record->opted_out_at = now();
            $record->save();
        }

        return $record->refresh();
    }
}
