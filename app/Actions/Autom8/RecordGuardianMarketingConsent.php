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
        $guardianSources = ['whatsapp', 'whatsapp_reply', 'guardian'];

        $existing = GuardianMarketingConsent::query()
            ->where('organization_id', $organization->id)
            ->where('phone_e164', $phoneE164)
            ->first();

        if ($existing !== null && $existing->opted_out_at !== null && !in_array($source, $guardianSources, true)) {
            return $existing;
        }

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

    public function recordStaffCapture(
        Organization $organization,
        string $phoneE164,
        string $source,
        string $formId,
        User $capturedBy,
    ): GuardianMarketingConsent {
        $record = $this->recordOptIn($organization, $phoneE164, $source, $capturedBy);
        $record->forceFill([
            'form_id' => $formId,
            'captured_by' => $capturedBy->name,
            'captured_at' => now(),
        ])->save();

        return $record->refresh();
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
