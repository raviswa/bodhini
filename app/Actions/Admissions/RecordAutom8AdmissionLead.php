<?php

namespace App\Actions\Admissions;

use App\Enums\AdmissionEnquirySource;
use App\Models\AdmissionEnquiry;
use App\Models\School;

/**
 * Map an Autom8 `lead.captured` webhook payload into the admissions CRM.
 *
 * Field names must match `docs/bodhini-integration-contract.md` once available.
 * This action is intentionally narrow so the webhook job stays thin.
 */
class RecordAutom8AdmissionLead
{
    public function __construct(private RecordAdmissionEnquiry $recordAdmissionEnquiry) {}

    /**
     * @param  array<string, mixed>  $payload  Contract-normalized lead body.
     */
    public function upsert(School $school, string $externalLeadId, array $payload): AdmissionEnquiry
    {
        $existing = AdmissionEnquiry::query()
            ->where('school_id', $school->id)
            ->where('external_lead_id', $externalLeadId)
            ->first();

        if ($existing !== null) {
            $updates = [];

            foreach (['contact_name', 'contact_phone', 'child_name', 'notes'] as $field) {
                if (array_key_exists($field, $payload)) {
                    $updates[$field] = $payload[$field];
                }
            }

            if ($updates !== []) {
                $existing->forceFill($updates)->save();
            }

            return $existing->refresh();
        }

        return $this->recordAdmissionEnquiry->create($school, [
            'source' => AdmissionEnquirySource::Autom8Lead,
            'external_lead_id' => $externalLeadId,
            'contact_name' => (string) ($payload['contact_name'] ?? 'Prospect'),
            'contact_phone' => (string) $payload['contact_phone'],
            'child_name' => $payload['child_name'] ?? null,
            'notes' => $payload['notes'] ?? null,
        ]);
    }
}
