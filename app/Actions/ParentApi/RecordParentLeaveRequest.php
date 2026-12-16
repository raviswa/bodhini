<?php

namespace App\Actions\ParentApi;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\StudentGuardianLeaveStatus;
use App\Exceptions\InvalidValueException;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecordParentLeaveRequest
{
    public function __construct(
        private GuardianChildAccess $access,
        private RecordAuditEvent $auditor,
    ) {}

    public function record(
        User $guardian,
        StudentRecord $enrollment,
        string $leaveDate,
        ?string $note = null,
    ): StudentGuardianLeaveRequest {
        if (!$this->access->guardianCanViewEnrollment($guardian, $enrollment)) {
            throw new InvalidValueException('This guardian cannot report leave for this child.');
        }

        return DB::transaction(function () use ($guardian, $enrollment, $leaveDate, $note): StudentGuardianLeaveRequest {
            $leave = StudentGuardianLeaveRequest::query()->create([
                'school_id' => $enrollment->school_id,
                'student_record_id' => $enrollment->id,
                'guardian_phone' => (string) $guardian->phone,
                'leave_date' => $leaveDate,
                'note' => $note,
                'status' => StudentGuardianLeaveStatus::Pending,
                'external_event_id' => (string) Str::ulid(),
            ]);

            $this->auditor->record(
                action: AuditAction::GuardianLeaveRequested,
                subject: $leave,
                context: ['guardian_id' => $guardian->id],
                actor: $guardian,
                school: $enrollment->school_id,
            );

            return $leave;
        });
    }
}
