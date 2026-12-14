<?php

namespace App\Actions\Autom8;

use App\Enums\StudentGuardianLeaveStatus;
use App\Models\School;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;

class RecordAutom8StudentLeaveRequest
{
    public function record(
        School $school,
        StudentRecord $enrollment,
        string $externalEventId,
        string $guardianPhone,
        string $leaveDate,
        ?string $note,
    ): StudentGuardianLeaveRequest {
        return StudentGuardianLeaveRequest::query()->firstOrCreate(
            ['external_event_id' => $externalEventId],
            [
                'school_id' => $school->id,
                'student_record_id' => $enrollment->id,
                'guardian_phone' => $guardianPhone,
                'leave_date' => $leaveDate,
                'note' => $note,
                'status' => StudentGuardianLeaveStatus::Pending,
            ],
        );
    }
}
