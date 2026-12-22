<?php

namespace App\Actions\Autom8;

use App\Actions\ParentApi\RecordGuardianLeaveRequest;
use App\Models\School;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;

class RecordAutom8StudentLeaveRequest
{
    public function __construct(private RecordGuardianLeaveRequest $recordLeave) {}

    public function record(
        School $school,
        StudentRecord $enrollment,
        string $externalEventId,
        string $guardianPhone,
        string $leaveDate,
        ?string $note,
        ?string $leaveUntil = null,
    ): StudentGuardianLeaveRequest {
        if ((int) $enrollment->school_id !== (int) $school->id) {
            throw new \InvalidArgumentException('child_not_in_campus');
        }

        return $this->recordLeave->record(
            $enrollment,
            $leaveDate,
            $leaveUntil,
            $note,
            $guardianPhone,
            $externalEventId,
            enforceWindow: false,
        );
    }
}
