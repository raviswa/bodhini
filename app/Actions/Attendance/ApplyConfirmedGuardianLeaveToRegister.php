<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceDayStatus;
use App\Enums\AttendanceEventSource;
use App\Enums\AttendanceEventType;
use App\Enums\AttendanceKind;
use App\Enums\AttendanceStatus;
use App\Enums\ParticipationStatus;
use App\Enums\StudentGuardianLeaveStatus;
use App\Exceptions\ClosedPeriodException;
use App\Exceptions\InvalidValueException;
use App\Models\AttendanceDay;
use App\Models\AttendanceRecord;
use App\Models\ProgramParticipation;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Calendar\SchoolCalendar;
use App\Services\School\SchoolContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Write confirmed guardian leave onto the daily or programme register.
 *
 * Future days stay confirmed and are applied when that school day arrives.
 */
class ApplyConfirmedGuardianLeaveToRegister
{
    public function __construct(
        private RecordAttendance $recordAttendance,
        private RecordProgramAttendance $recordProgramAttendance,
        private SchoolCalendar $calendar,
        private SchoolContext $schoolContext,
    ) {}

    public function apply(StudentGuardianLeaveRequest $leave, ?User $actor = null): StudentGuardianLeaveRequest
    {
        $leave->loadMissing('studentRecord.school');

        if ($leave->status !== StudentGuardianLeaveStatus::Confirmed) {
            return $leave;
        }

        $enrollment = $leave->studentRecord;

        if ($enrollment === null || $enrollment->school === null) {
            return $leave;
        }

        $this->schoolContext->set($enrollment->school, remember: false);
        academic_period_context()->resolveFor($enrollment->school);

        $today = school_today($enrollment->school_id);
        $from = $leave->leave_date->copy()->startOfDay();
        $until = $leave->leave_until->copy()->startOfDay();
        $appliedThrough = $leave->register_applied_through?->copy()->startOfDay();

        if ($appliedThrough !== null) {
            $from = $appliedThrough->copy()->addDay();
        }

        $cursor = $from->copy();
        $lastApplied = $appliedThrough;

        while ($cursor->lte($until) && $cursor->lte($today)) {
            $this->applyDay($leave, $enrollment, $cursor, $actor);
            $lastApplied = $cursor->copy();
            $cursor->addDay();
        }

        if ($lastApplied !== null) {
            $leave->register_applied_through = $lastApplied;
            $leave->save();
        }

        return $leave->refresh();
    }

    private function applyDay(
        StudentGuardianLeaveRequest $leave,
        StudentRecord $enrollment,
        Carbon $day,
        ?User $actor,
    ): void {
        $section = $enrollment->sectionOn($day);
        $closure = $this->calendar->closureOn((int) $enrollment->school_id, $section?->id, $day);

        if ($closure !== null) {
            return;
        }

        $reason = $leave->note ?: 'Guardian leave';
        $wroteDaily = $this->writeDailyRegister($enrollment, $day, $reason, $actor);
        $wroteProgramme = $this->writeProgrammeRegister($enrollment, $day, $leave, $actor);

        if (!$wroteDaily && !$wroteProgramme) {
            Log::info('Confirmed guardian leave could not be written to a register.', [
                'student_guardian_leave_request_id' => $leave->id,
                'attended_on' => $day->toDateString(),
            ]);
        }
    }

    private function writeDailyRegister(
        StudentRecord $enrollment,
        Carbon $day,
        string $reason,
        ?User $actor,
    ): bool {
        $existing = AttendanceRecord::query()
            ->where('student_record_id', $enrollment->id)
            ->whereDate('attended_on', $day->toDateString())
            ->where('register_key', 'daily')
            ->first();

        if ($existing !== null && $existing->status->countsAsPresent()) {
            return true;
        }

        try {
            $this->recordAttendance->record(
                enrollment: $enrollment,
                status: AttendanceStatus::Excused,
                date: $day,
                kind: AttendanceKind::Daily,
                actor: $actor,
                reason: $reason,
                source: 'guardian_leave',
            );

            return true;
        } catch (InvalidValueException|ClosedPeriodException) {
            return false;
        }
    }

    private function writeProgrammeRegister(
        StudentRecord $enrollment,
        Carbon $day,
        StudentGuardianLeaveRequest $leave,
        ?User $actor,
    ): bool {
        $participations = ProgramParticipation::query()
            ->where('student_record_id', $enrollment->id)
            ->whereIn('status', [ParticipationStatus::Requested, ParticipationStatus::Active])
            ->get();

        if ($participations->isEmpty()) {
            return false;
        }

        $school = $enrollment->school;
        $wrote = false;

        foreach ($participations as $participation) {
            $existing = AttendanceDay::query()
                ->where('school_id', $enrollment->school_id)
                ->where('subject_type', 'student_record')
                ->where('subject_id', $enrollment->id)
                ->where('program_id', $participation->program_id)
                ->whereDate('attended_on', $day->toDateString())
                ->first();

            if ($existing !== null && in_array($existing->status, [
                AttendanceDayStatus::Present,
                AttendanceDayStatus::Late,
                AttendanceDayStatus::StillOnPremises,
                AttendanceDayStatus::Partial,
            ], true)) {
                $wrote = true;

                continue;
            }

            $result = $this->recordProgramAttendance->record(
                student: $enrollment,
                school: $school,
                eventType: AttendanceEventType::MarkAbsent,
                programId: $participation->program_id,
                recordedAt: $day->copy()->setTime(9, 0),
                source: AttendanceEventSource::Manual,
                actor: $actor,
                meta: [
                    'source' => 'guardian_leave',
                    'leave_id' => $leave->id,
                    'note' => $leave->note,
                ],
            );

            if (!isset($result['status'])) {
                $wrote = true;
            }
        }

        return $wrote;
    }
}
