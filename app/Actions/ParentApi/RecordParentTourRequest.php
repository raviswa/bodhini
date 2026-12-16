<?php

namespace App\Actions\ParentApi;

use App\Actions\Admissions\RecordAutom8AdmissionLead;
use App\Enums\AdmissionEnquiryStatus;
use App\Exceptions\InvalidValueException;
use App\Models\AdmissionEnquiry;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Support\Str;

class RecordParentTourRequest
{
    public function __construct(
        private GuardianChildAccess $access,
        private RecordAutom8AdmissionLead $recordLead,
    ) {}

    /**
     * @param  array{contact_name?: string, contact_phone?: string, child_name?: string, visit_at?: string|null}  $attributes
     */
    public function record(User $guardian, StudentRecord $enrollment, array $attributes = []): AdmissionEnquiry
    {
        if (!$this->access->guardianCanViewEnrollment($guardian, $enrollment)) {
            throw new InvalidValueException('This guardian cannot book a tour for this campus.');
        }

        $school = $enrollment->school;

        if ($school === null) {
            throw new InvalidValueException('This child has no campus.');
        }

        $enquiry = $this->recordLead->upsert($school, (string) Str::ulid(), [
            'contact_name' => (string) ($attributes['contact_name'] ?? $guardian->name),
            'contact_phone' => (string) ($attributes['contact_phone'] ?? $guardian->phone),
            'child_name' => $attributes['child_name'] ?? null,
            'intent' => 'tour',
            'visit_at' => $attributes['visit_at'] ?? null,
            'notes' => 'Tour requested from parent app by guardian #'.$guardian->id,
        ]);

        if ($enquiry->status === AdmissionEnquiryStatus::Enquiry && ($attributes['visit_at'] ?? null) === null) {
            $enquiry->forceFill([
                'notes' => trim(($enquiry->notes ?? '')."\nTour requested; awaiting staff to schedule."),
            ])->save();
        }

        return $enquiry->refresh();
    }
}
