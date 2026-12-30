<?php

namespace App\Actions\Admissions;

use App\Actions\Inbox\NotifyWorkInbox;
use App\Enums\AdmissionEnquirySource;
use App\Enums\AdmissionEnquiryStatus;
use App\Models\AdmissionEnquiry;
use App\Models\School;
use App\Services\ParentApi\ParentApiPhone;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Map an Autom8 `lead.captured` webhook payload into the admissions CRM.
 *
 * Field names must match `docs/bodhini-integration-contract.md` once available.
 * This action is intentionally narrow so the webhook job stays thin.
 *
 * One family has one open enquiry per campus: a second lead from the same
 * phone updates it instead of opening another.
 */
class RecordAutom8AdmissionLead
{
    public function __construct(
        private RecordAdmissionEnquiry $recordAdmissionEnquiry,
        private AdvanceAdmissionEnquiry $advanceAdmissionEnquiry,
        private ParentApiPhone $phones,
        private NotifyWorkInbox $workInbox,
    ) {}

    /**
     * @param  array<string, mixed>  $payload  Contract-normalized lead body; may carry `intent` and `visit_at`.
     */
    public function upsert(School $school, string $externalLeadId, array $payload): AdmissionEnquiry
    {
        $phone = $this->phones->normalize((string) ($payload['contact_phone'] ?? ''));

        $enquiry = AdmissionEnquiry::query()
            ->where('school_id', $school->id)
            ->where('external_lead_id', $externalLeadId)
            ->first();

        $isNew = false;

        if ($enquiry !== null) {
            $enquiry = $this->update($enquiry, $payload, $phone, appendNotes: false);
        } elseif (($enquiry = $this->openEnquiryForPhone($school, $phone)) !== null) {
            $enquiry = $this->update($enquiry, $payload, $phone, appendNotes: true, externalLeadId: $externalLeadId);
        } else {
            $enquiry = $this->recordAdmissionEnquiry->create($school, [
                'source' => AdmissionEnquirySource::Autom8Lead,
                'external_lead_id' => $externalLeadId,
                'contact_name' => (string) ($payload['contact_name'] ?? 'Prospect'),
                'contact_phone' => $phone,
                'child_name' => $payload['child_name'] ?? null,
                'notes' => $payload['notes'] ?? null,
            ], notifyStaff: false);
            $isNew = true;
        }

        $enquiry = $this->scheduleVisit($school, $enquiry, $payload);

        if ($isNew) {
            $this->workInbox->notify($enquiry);
        }

        return $enquiry;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function update(AdmissionEnquiry $enquiry, array $payload, string $phone, bool $appendNotes, ?string $externalLeadId = null): AdmissionEnquiry
    {
        $updates = [];

        foreach (['contact_name', 'child_name'] as $field) {
            if (array_key_exists($field, $payload) && filled($payload[$field]) && $payload[$field] !== 'Prospect') {
                $updates[$field] = $payload[$field];
            }
        }

        if ($phone !== '') {
            $updates['contact_phone'] = $phone;
        }

        if (filled($payload['notes'] ?? null)) {
            $updates['notes'] = $appendNotes ? $this->appendNote($enquiry->notes, $payload['notes']) : $payload['notes'];
        }

        if ($externalLeadId !== null && $enquiry->external_lead_id === null) {
            $updates['external_lead_id'] = $externalLeadId;
        }

        if ($updates !== []) {
            $enquiry->forceFill($updates)->save();
        }

        return $enquiry->refresh();
    }

    private function appendNote(?string $existing, mixed $note): ?string
    {
        $note = is_string($note) ? trim($note) : '';

        if ($note === '' || ($existing !== null && str_contains($existing, $note))) {
            return $existing;
        }

        return $existing === null || $existing === '' ? $note : $existing."\n".$note;
    }

    private function openEnquiryForPhone(School $school, string $phone): ?AdmissionEnquiry
    {
        if ($phone === '') {
            return null;
        }

        return AdmissionEnquiry::query()
            ->open()
            ->where('school_id', $school->id)
            ->whereIn('contact_phone', $this->phones->variants($phone))
            ->orderBy('id')
            ->first();
    }

    /**
     * Book the tour the lead asked for. Only a tour or visit intent with a time counts.
     *
     * @param  array<string, mixed>  $payload
     */
    private function scheduleVisit(School $school, AdmissionEnquiry $enquiry, array $payload): AdmissionEnquiry
    {
        $visitAt = $this->visitAt($school, $payload);

        if ($visitAt === null || !$this->wantsVisit($payload) || !in_array($enquiry->status, [AdmissionEnquiryStatus::Enquiry, AdmissionEnquiryStatus::Contacted, AdmissionEnquiryStatus::VisitScheduled], true)) {
            return $enquiry;
        }

        if ($enquiry->status === AdmissionEnquiryStatus::VisitScheduled && $enquiry->visit_at?->equalTo($visitAt)) {
            return $enquiry;
        }

        return $this->advanceAdmissionEnquiry->advance($enquiry, AdmissionEnquiryStatus::VisitScheduled, ['visit_at' => $visitAt]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function wantsVisit(array $payload): bool
    {
        $intent = mb_strtolower((string) ($payload['intent'] ?? ''));

        return str_contains($intent, 'tour') || str_contains($intent, 'visit');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function visitAt(School $school, array $payload): ?CarbonInterface
    {
        $value = $payload['visit_at'] ?? null;

        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value, school_timezone($school));
        } catch (Throwable) {
            return null;
        }
    }
}
