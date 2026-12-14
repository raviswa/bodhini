<?php

namespace App\Actions\Admissions;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AdmissionEnquiryStatus;
use App\Enums\AuditAction;
use App\Models\AdmissionEnquiry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdvanceAdmissionEnquiry
{
    public function __construct(private RecordAuditEvent $auditor) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function advance(AdmissionEnquiry $enquiry, AdmissionEnquiryStatus $status, array $attributes = [], ?User $actor = null): AdmissionEnquiry
    {
        return DB::transaction(function () use ($enquiry, $status, $attributes, $actor): AdmissionEnquiry {
            $enquiry->forceFill([
                'status' => $status,
                'notes' => $attributes['notes'] ?? $enquiry->notes,
                'follow_up_at' => $attributes['follow_up_at'] ?? $enquiry->follow_up_at,
                'lost_reason' => $attributes['lost_reason'] ?? $enquiry->lost_reason,
                'converted_user_id' => $attributes['converted_user_id'] ?? $enquiry->converted_user_id,
            ])->save();

            $this->auditor->record(
                action: AuditAction::AdmissionEnquiryAdvanced,
                subject: $enquiry,
                context: ['status' => $status->value],
                actor: $actor,
                school: $enquiry->school_id,
            );

            return $enquiry->refresh();
        });
    }
}
