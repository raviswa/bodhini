<?php

namespace App\Actions\Portal;

use App\Actions\Inbox\NotifyWorkInbox;
use App\Enums\PortalRequestStatus;
use App\Enums\PortalRequestType;
use App\Exceptions\InvalidValueException;
use App\Models\PortalRequest;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\ParentApi\GuardianChildAccess;

/**
 * Guardian submits structured proposed changes (default edit path).
 *
 * WhatsApp deep links do not depend on the legacy portal Requests area toggle.
 */
class SubmitChildCorrectionRequest
{
    public function __construct(
        private GuardianChildAccess $access,
        private NotifyWorkInbox $workInbox,
    ) {}

    /**
     * @param  array<string, mixed>  $proposedChanges
     */
    public function submit(
        User $guardian,
        StudentRecord $enrollment,
        array $proposedChanges,
        ?string $message = null,
    ): PortalRequest {
        if (!$this->access->guardianCanViewEnrollment($guardian, $enrollment)) {
            throw new InvalidValueException('This guardian cannot ask about this child.');
        }

        if ($proposedChanges === []) {
            throw new InvalidValueException('Choose at least one detail to correct.');
        }

        $alreadyAsked = PortalRequest::query()
            ->where('school_id', $enrollment->school_id)
            ->where('student_record_id', $enrollment->id)
            ->where('requested_by', $guardian->id)
            ->where('type', PortalRequestType::Correction)
            ->whereIn('status', [PortalRequestStatus::Submitted, PortalRequestStatus::InReview])
            ->exists();

        if ($alreadyAsked) {
            throw new InvalidValueException('You already asked for a correction. The school has not answered yet.');
        }

        $request = PortalRequest::create([
            'school_id' => $enrollment->school_id,
            'student_record_id' => $enrollment->id,
            'requested_by' => $guardian->id,
            'type' => PortalRequestType::Correction,
            'status' => PortalRequestStatus::Submitted,
            'subject' => 'Child details correction',
            'message' => $message,
            'proposed_changes' => $proposedChanges,
        ]);

        $this->workInbox->notify($request, $guardian);

        return $request;
    }
}
