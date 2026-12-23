<?php

namespace App\Actions\Autom8;

use App\Actions\Attendance\ApplyConfirmedGuardianLeaveToRegister;
use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\StudentGuardianLeaveStatus;
use App\Exceptions\InvalidValueException;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Staff answer to a guardian absence request.
 *
 * Confirming writes informed leave onto the attendance register for days that
 * have already started. Future days are applied when they arrive.
 */
class DecideStudentGuardianLeaveRequest
{
    public function __construct(
        private RecordAuditEvent $auditor,
        private ApplyConfirmedGuardianLeaveToRegister $applyRegister,
        private QueueGuardianWhatsapp $whatsapp,
    ) {}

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

            if ($status === StudentGuardianLeaveStatus::Confirmed) {
                $this->applyRegister->apply($locked, $actor);
            }

            $decided = $locked->refresh();

            DB::afterCommit(function () use ($decided): void {
                $this->notifyGuardians($decided);
            });

            return $decided;
        });
    }

    private function notifyGuardians(StudentGuardianLeaveRequest $leave): void
    {
        $leave->loadMissing('studentRecord.user');
        $enrollment = $leave->studentRecord;

        if ($enrollment === null) {
            return;
        }

        $decision = $leave->status === StudentGuardianLeaveStatus::Confirmed ? 'accepted' : 'declined';

        $this->whatsapp->queue(
            $enrollment,
            'leave_decision',
            [
                'leave_date' => $leave->rangeLabel(),
                'decision' => $decision,
            ],
            'leave_decision:'.$leave->id.':'.$leave->status->value,
        );
    }
}
