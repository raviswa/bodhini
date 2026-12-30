<?php

namespace App\Actions\Admissions;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Autom8\PushAdmissionEnquiryState;
use App\Actions\Inbox\NotifyWorkInbox;
use App\Enums\AdmissionEnquirySource;
use App\Enums\AdmissionEnquiryStatus;
use App\Enums\AuditAction;
use App\Models\AdmissionEnquiry;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordAdmissionEnquiry
{
    public function __construct(
        private RecordAuditEvent $auditor,
        private PushAdmissionEnquiryState $pushAdmissionEnquiryState,
        private NotifyWorkInbox $workInbox,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(School $school, array $attributes, ?User $actor = null, bool $notifyStaff = true): AdmissionEnquiry
    {
        $enquiry = DB::transaction(function () use ($school, $attributes, $actor): AdmissionEnquiry {
            $enquiry = AdmissionEnquiry::query()->create([
                'organization_id' => $school->organization_id,
                'school_id' => $school->id,
                'academic_year_id' => $attributes['academic_year_id'] ?? $school->academic_year_id,
                'program_id' => $attributes['program_id'] ?? null,
                'academic_cycle_section_id' => $attributes['academic_cycle_section_id'] ?? null,
                'status' => $attributes['status'] ?? AdmissionEnquiryStatus::Enquiry,
                'source' => $attributes['source'] ?? AdmissionEnquirySource::Other,
                'contact_name' => $attributes['contact_name'],
                'contact_phone' => $attributes['contact_phone'],
                'contact_email' => $attributes['contact_email'] ?? null,
                'child_name' => $attributes['child_name'] ?? null,
                'notes' => $attributes['notes'] ?? null,
                'follow_up_at' => $attributes['follow_up_at'] ?? null,
                'external_lead_id' => $attributes['external_lead_id'] ?? null,
                'assigned_to' => $attributes['assigned_to'] ?? null,
                'created_by' => $actor?->getKey(),
            ]);

            $this->auditor->record(
                action: AuditAction::AdmissionEnquiryRecorded,
                subject: $enquiry,
                context: ['source' => $enquiry->source->value],
                actor: $actor,
                school: $school,
            );

            return $enquiry;
        });

        $this->pushAdmissionEnquiryState->push($enquiry->refresh());

        if ($notifyStaff) {
            $this->workInbox->notify($enquiry, $actor);
        }

        return $enquiry;
    }
}
