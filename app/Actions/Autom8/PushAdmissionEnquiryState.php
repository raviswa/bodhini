<?php

namespace App\Actions\Autom8;

use App\Contracts\Autom8\Autom8Client;
use App\Models\AdmissionEnquiry;
use App\Models\TenantWhatsappChannel;
use Illuminate\Support\Str;
use Throwable;

class PushAdmissionEnquiryState
{
    public function __construct(private Autom8Client $client) {}

    public function push(AdmissionEnquiry $enquiry): void
    {
        $channel = TenantWhatsappChannel::query()
            ->where('organization_id', $enquiry->organization_id)
            ->where(function ($query) use ($enquiry): void {
                $query->where('school_id', $enquiry->school_id)
                    ->orWhere('campus_key', TenantWhatsappChannel::ORG_CAMPUS_KEY);
            })
            ->orderByRaw('school_id is null')
            ->first();

        if ($channel === null || !$channel->hasCredentials()) {
            return;
        }

        $sequence = ((int) $enquiry->partner_state_sequence) + 1;
        $enquiry->forceFill(['partner_state_sequence' => $sequence])->save();

        $organizationPublicId = (string) $enquiry->organization()->value('public_id');
        $campusKey = (string) ($enquiry->school()->value('public_id') ?: TenantWhatsappChannel::ORG_CAMPUS_KEY);

        $body = json_encode([
            'org_id' => $organizationPublicId,
            'entity_type' => 'enquiry',
            'bodhini_external_id' => (string) $enquiry->public_id,
            'sequence' => $sequence,
            'campus_key' => $campusKey,
            'source' => 'bodhini',
            'record' => [
                'guardian_phone' => (string) $enquiry->contact_phone,
                'stage' => $enquiry->status->value,
            ],
        ], JSON_THROW_ON_ERROR);

        try {
            $this->client->putState(
                (string) $channel->api_key,
                $body,
                (string) Str::ulid(),
                (string) Str::ulid(),
            );
        } catch (Throwable) {
            // Stage is already stored in Bodhini. Reconciliation reports a missed push.
        }
    }
}
