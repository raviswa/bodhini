<?php

namespace App\Actions\ParentApi;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\StudentGuardianLeaveStatus;
use App\Exceptions\InvalidValueException;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use App\Models\User;
use App\Notifications\GuardianLeaveRequestedNotification;
use App\Services\ParentApi\ResolveGuardianLeaveTeacher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Store one pending absence request for a child, including a multi-day range.
 */
class RecordGuardianLeaveRequest
{
    public function __construct(
        private ResolveGuardianLeaveTeacher $teachers,
        private RecordAuditEvent $auditor,
    ) {}

    public function record(
        StudentRecord $enrollment,
        string $leaveFrom,
        ?string $leaveUntil = null,
        ?string $note = null,
        ?string $guardianPhone = null,
        ?string $externalEventId = null,
        ?User $actor = null,
        bool $enforceWindow = true,
    ): StudentGuardianLeaveRequest {
        $from = Carbon::parse($leaveFrom)->startOfDay();
        $until = Carbon::parse($leaveUntil ?: $leaveFrom)->startOfDay();
        $today = school_today($enrollment->school_id);

        if ($until->lt($from)) {
            throw new InvalidValueException('The last day away cannot be before the first day.');
        }

        if ($from->diffInDays($until) > 30) {
            throw new InvalidValueException('One absence request can cover at most 31 days.');
        }

        if ($enforceWindow) {
            if ($from->lt($today->copy()->subDays(7))) {
                throw new InvalidValueException('Absence can only be reported up to seven days back.');
            }

            if ($until->gt($today->copy()->addDays(90))) {
                throw new InvalidValueException('Absence can only be reported up to 90 days ahead.');
            }
        }

        $overlap = StudentGuardianLeaveRequest::query()
            ->where('student_record_id', $enrollment->id)
            ->whereIn('status', [StudentGuardianLeaveStatus::Pending, StudentGuardianLeaveStatus::Confirmed])
            ->covering($from->toDateString(), $until->toDateString())
            ->exists();

        if ($overlap) {
            throw new InvalidValueException('An absence request already covers one of those days.');
        }

        if ($externalEventId !== null) {
            $existing = StudentGuardianLeaveRequest::query()
                ->where('external_event_id', $externalEventId)
                ->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        $teacher = $this->teachers->forEnrollment($enrollment, $from);

        $leave = DB::transaction(function () use ($enrollment, $from, $until, $note, $guardianPhone, $externalEventId, $actor, $teacher): StudentGuardianLeaveRequest {
            $leave = StudentGuardianLeaveRequest::query()->create([
                'school_id' => $enrollment->school_id,
                'student_record_id' => $enrollment->id,
                'assigned_teacher_id' => $teacher?->id,
                'guardian_phone' => (string) ($guardianPhone ?? ''),
                'leave_date' => $from->toDateString(),
                'leave_until' => $until->toDateString(),
                'note' => $note,
                'status' => StudentGuardianLeaveStatus::Pending,
                'external_event_id' => $externalEventId ?? (string) Str::ulid(),
            ]);

            $this->auditor->record(
                action: AuditAction::GuardianLeaveRequested,
                subject: $leave,
                context: [
                    'guardian_id' => $actor?->id,
                    'leave_until' => $until->toDateString(),
                    'assigned_teacher_id' => $teacher?->id,
                ],
                actor: $actor,
                school: $enrollment->school_id,
            );

            return $leave;
        });

        $this->notify($leave, $teacher);

        return $leave;
    }

    private function notify(StudentGuardianLeaveRequest $leave, ?User $teacher): void
    {
        $notification = new GuardianLeaveRequestedNotification($leave);

        if ($teacher !== null) {
            $teacher->notify($notification);

            return;
        }

        $leave->loadMissing('studentRecord.school');
        $school = $leave->studentRecord->school;

        if ($school === null) {
            return;
        }

        school_context()->set($school, remember: false);

        $office = User::permission('manage guardian leave')->get();

        if ($office->isNotEmpty()) {
            Notification::send($office, $notification);
        }
    }
}
