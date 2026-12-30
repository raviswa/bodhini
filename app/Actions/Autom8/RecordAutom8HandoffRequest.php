<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Inbox\NotifyWorkInbox;
use App\Enums\AuditAction;
use App\Enums\WhatsappHandoffStatus;
use App\Models\Organization;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\WhatsappHandoffRequest;

class RecordAutom8HandoffRequest
{
    public function __construct(
        private RecordAuditEvent $auditor,
        private NotifyWorkInbox $workInbox,
    ) {}

    /**
     * Keep a guardian's "let me talk to a person" request for staff to answer.
     *
     * The webhook event id makes a replayed event a no-op.
     */
    public function record(
        School $school,
        Organization $organization,
        string $externalEventId,
        string $guardianPhone,
        ?string $reason,
        ?string $autom8SessionId,
        ?StudentRecord $enrollment = null,
    ): WhatsappHandoffRequest {
        $handoff = WhatsappHandoffRequest::query()->firstOrCreate(
            ['external_event_id' => $externalEventId],
            [
                'school_id' => $school->id,
                'organization_id' => $organization->id,
                'guardian_phone' => $guardianPhone,
                'student_record_id' => $enrollment?->id,
                'reason' => $reason,
                'autom8_session_id' => $autom8SessionId,
                'status' => WhatsappHandoffStatus::Open,
            ],
        );

        if ($handoff->wasRecentlyCreated) {
            $this->auditor->record(
                action: AuditAction::WhatsappHandoffRecorded,
                subject: $handoff,
                context: ['reason' => $reason],
                actor: null,
                school: $school,
            );

            $this->workInbox->notify($handoff);
        }

        return $handoff;
    }
}
