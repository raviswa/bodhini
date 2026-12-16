<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\StudentGuardianLeaveStatus;
use App\Exceptions\InvalidValueException;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Staff answer to a leave note a guardian sent on WhatsApp.
 *
 * This only moves the request's own status. It never writes attendance:
 * the register stays the teacher's record.
 */
class DecideStudentGuardianLeaveRequest
{
    public function __construct(private RecordAuditEvent $auditor) {}

    public function confirm(StudentGuardianLeaveRequest $request, ?User $actor = null): StudentGuardianLeaveRequest
    {
        return $this->decide($request, StudentGuardianLeaveStatus::Confirmed, $actor);
    }

    public function reject(StudentGuardianLeaveRequest $request, ?User $actor = null): StudentGuardianLeaveRequest
    {
        return $this->decide($request, StudentGuardianLeaveStatus::Rejected, $actor);
    }

    private function decide(
        StudentGuardianLeaveRequest $request,
        StudentGuardianLeaveStatus $status,
        ?User $actor,
    ): StudentGuardianLeaveRequest {
        return DB::transaction(function () use ($request, $status, $actor): StudentGuardianLeaveRequest {
            $locked = StudentGuardianLeaveRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($locked->status !== StudentGuardianLeaveStatus::Pending) {
                throw new InvalidValueException('This leave note has already been answered.');
            }

            $locked->status = $status;
            $locked->save();

            $this->auditor->record(
                action: AuditAction::GuardianLeaveDecided,
                subject: $locked,
                context: ['status' => $status->value],
                actor: $actor,
                school: $locked->school_id,
            );

            return $locked;
        });
    }
}
