<?php

namespace App\Actions\ParentApi;

use App\Exceptions\InvalidValueException;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\ParentApi\GuardianChildAccess;

class RecordParentLeaveRequest
{
    public function __construct(
        private GuardianChildAccess $access,
        private RecordGuardianLeaveRequest $recordLeave,
    ) {}

    public function record(
        User $guardian,
        StudentRecord $enrollment,
        string $leaveDate,
        ?string $note = null,
        ?string $leaveUntil = null,
    ): StudentGuardianLeaveRequest {
        if (!$this->access->guardianCanViewEnrollment($guardian, $enrollment)) {
            throw new InvalidValueException('This guardian cannot report leave for this child.');
        }

        return $this->recordLeave->record(
            $enrollment,
            $leaveDate,
            $leaveUntil,
            $note,
            (string) $guardian->phone,
            actor: $guardian,
        );
    }
}
