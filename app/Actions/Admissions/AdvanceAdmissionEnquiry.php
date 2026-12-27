<?php

namespace App\Actions\Admissions;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Autom8\PushAdmissionEnquiryState;
use App\Enums\AdmissionEnquiryStatus;
use App\Enums\AuditAction;
use App\Exceptions\AdmissionParentProvisionException;
use App\Exceptions\InvalidValueException;
use App\Models\AdmissionEnquiry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdvanceAdmissionEnquiry
{
    public function __construct(
        private RecordAuditEvent $auditor,
        private QueueAdmissionTourConfirmation $tourConfirmation,
        private ProvisionParentFromAdmissionEnquiry $provisionParent,
        private PushAdmissionEnquiryState $pushAdmissionEnquiryState,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function advance(AdmissionEnquiry $enquiry, AdmissionEnquiryStatus $status, array $attributes = [], ?User $actor = null): AdmissionEnquiry
    {
        $previousStatus = $enquiry->status;
        $previousVisitAt = $enquiry->visit_at;

        $enquiry = DB::transaction(function () use ($enquiry, $status, $attributes, $actor): AdmissionEnquiry {
            $enquiry->forceFill([
                'status' => $status,
                'notes' => $attributes['notes'] ?? $enquiry->notes,
                'follow_up_at' => $attributes['follow_up_at'] ?? $enquiry->follow_up_at,
                'visit_at' => $attributes['visit_at'] ?? $enquiry->visit_at,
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

        $this->confirmTour($enquiry, $previousStatus, $previousVisitAt);
        $this->provisionGuardian($enquiry, $previousStatus, $actor);
        $this->pushAdmissionEnquiryState->push($enquiry->refresh());

        return $enquiry;
    }

    /**
     * Confirm on WhatsApp when a tour is newly booked or moved.
     */
    private function confirmTour(AdmissionEnquiry $enquiry, AdmissionEnquiryStatus $previousStatus, mixed $previousVisitAt): void
    {
        if ($enquiry->status !== AdmissionEnquiryStatus::VisitScheduled || $enquiry->visit_at === null) {
            return;
        }

        $isNewlyScheduled = $previousStatus !== AdmissionEnquiryStatus::VisitScheduled;
        $visitMoved = $previousVisitAt === null || !$enquiry->visit_at->equalTo($previousVisitAt);

        if ($isNewlyScheduled || $visitMoved) {
            $this->tourConfirmation->queue($enquiry);
        }
    }

    /**
     * Create the guardian account once, on admission. The status is already saved.
     */
    private function provisionGuardian(AdmissionEnquiry $enquiry, AdmissionEnquiryStatus $previousStatus, ?User $actor): void
    {
        if ($enquiry->status !== AdmissionEnquiryStatus::Admitted || $previousStatus === AdmissionEnquiryStatus::Admitted) {
            return;
        }

        try {
            $this->provisionParent->provision($enquiry, $actor);
        } catch (InvalidValueException $exception) {
            $this->auditor->record(
                action: AuditAction::AdmissionEnquiryParentProvisionSkipped,
                subject: $enquiry,
                context: [
                    'provision' => $exception instanceof AdmissionParentProvisionException && in_array($exception->reason, ['ambiguous', 'existing_parent'], true)
                        ? 'provision:skipped_ambiguous'
                        : 'provision:skipped',
                    'reason' => $exception instanceof AdmissionParentProvisionException ? $exception->reason : 'invalid',
                    'message' => $exception->getMessage(),
                ],
                actor: $actor,
                school: $enquiry->school_id,
            );
        }
    }
}
