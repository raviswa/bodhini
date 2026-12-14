<?php

namespace App\Services\Autom8;

use App\Models\GuardianMarketingConsent;
use App\Models\Organization;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Autom8MarketingAudienceContactBuilder
{
    /**
     * @return list<array{phone: string, name: string, marketing_opt_in: bool, locale: string}>
     */
    public function buildForCampus(Organization $organization, School $school): array
    {
        $learnerUserIds = StudentRecord::query()
            ->attending()
            ->where('school_id', $school->id)
            ->pluck('user_id');

        if ($learnerUserIds->isEmpty()) {
            return [];
        }

        $guardianUserIds = DB::table('parent_record_user')
            ->join('parent_records', 'parent_records.id', '=', 'parent_record_user.parent_record_id')
            ->whereIn('parent_record_user.user_id', $learnerUserIds)
            ->pluck('parent_records.user_id');

        $guardians = User::query()
            ->whereIn('id', $guardianUserIds)
            ->whereNotNull('phone')
            ->get(['id', 'name', 'phone']);

        $consents = GuardianMarketingConsent::query()
            ->where('organization_id', $organization->id)
            ->whereIn('phone_e164', $guardians->pluck('phone'))
            ->get()
            ->keyBy('phone_e164');

        $contacts = [];

        foreach ($guardians as $guardian) {
            $phone = (string) $guardian->phone;
            $consent = $consents->get($phone);

            if ($consent === null || !$consent->hasMarketingOptIn()) {
                continue;
            }

            $contacts[] = [
                'phone' => $phone,
                'name' => mb_substr((string) $guardian->name, 0, 80),
                'marketing_opt_in' => true,
                'locale' => 'en',
            ];
        }

        return $contacts;
    }
}
