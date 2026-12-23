<?php

namespace App\Console\Commands;

use App\Actions\Attendance\RecordProgramAttendance;
use App\Enums\AttendanceEventSource;
use App\Enums\AttendanceEventType;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\ParticipationStatus;
use App\Enums\ProgramType;
use App\Enums\StudentGuardianLeaveStatus;
use App\Models\AttendanceDay;
use App\Models\AttendanceRecord;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\ProgramSession;
use App\Models\School;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use App\Services\Attendance\AttendanceSettingsResolver;
use App\Services\Calendar\SchoolCalendar;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class SendDayProgrammeAbsentAlerts extends Command
{
    protected $signature = 'attendance:send-absent-alerts {--school= : Limit to one school id}';

    protected $description = 'Mark unmarked day-programme children absent after the cutoff and tell their guardians on WhatsApp.';

    public function handle(
        RecordProgramAttendance $attendance,
        AttendanceSettingsResolver $settings,
        SchoolCalendar $calendar,
    ): int {
        $schoolId = $this->option('school');

        School::query()
            ->whereNotNull('organization_id')
            ->when($schoolId !== null, fn ($query) => $query->whereKey((int) $schoolId))
            ->orderBy('id')
            ->each(function (School $school) use ($attendance, $settings, $calendar): void {
                $now = school_now($school);
                $today = $now->toDateString();

                if ($calendar->closureOn((int) $school->id, null, $now) !== null) {
                    return;
                }

                $programs = Program::query()
                    ->where('school_id', $school->id)
                    ->active()
                    ->whereIn('type', array_map(fn (ProgramType $type): string => $type->value, ProgramType::dayProgrammeAttendanceTypes()))
                    ->with('sessions')
                    ->get();

                foreach ($programs as $program) {
                    $cutoff = $this->cutoff($school, $program, $now, $settings);

                    if ($cutoff === null || $now->lt($cutoff)) {
                        continue;
                    }

                    $participations = ProgramParticipation::query()
                        ->with('studentRecord.user')
                        ->where('school_id', $school->id)
                        ->where('program_id', $program->id)
                        ->where('status', ParticipationStatus::Active)
                        ->where(function ($query) use ($today): void {
                            $query->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today);
                        })
                        ->where(function ($query) use ($today): void {
                            $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today);
                        })
                        ->get();

                    foreach ($participations as $participation) {
                        $student = $participation->studentRecord;

                        if ($student === null || !$this->shouldMarkAbsent($school, $student->id, $today, $calendar, $now)) {
                            continue;
                        }

                        $attendance->record(
                            student: $student,
                            school: $school,
                            eventType: AttendanceEventType::MarkAbsent,
                            programId: $program->id,
                            recordedAt: $cutoff,
                            source: AttendanceEventSource::SystemCutoff,
                            meta: ['source' => 'system_cutoff'],
                        );
                    }
                }
            });

        return self::SUCCESS;
    }

    private function cutoff(School $school, Program $program, Carbon $now, AttendanceSettingsResolver $settings): ?Carbon
    {
        $configured = $settings->forScan($school, $program->id)->absent_cutoff_time;
        $date = $now->toDateString();

        if (filled($configured)) {
            return Carbon::parse($date.' '.$this->clock($configured), $now->getTimezone());
        }

        /** @var Collection<int, ProgramSession> $sessions */
        $sessions = $program->sessions
            ->filter(fn (ProgramSession $session): bool => $session->is_active
                && ($session->weekday === null || (int) $session->weekday === (int) $now->dayOfWeek));

        if ($program->sessions->isNotEmpty() && $sessions->isEmpty()) {
            return null;
        }

        if ($sessions->isNotEmpty()) {
            $starts = $sessions
                ->map(fn (ProgramSession $session): Carbon => Carbon::parse($date.' '.$this->clock($session->starts_at), $now->getTimezone()))
                ->sortBy(fn (Carbon $start): int => $start->getTimestamp());

            return $starts->first()->copy()->addHour();
        }

        if ($now->isWeekend()) {
            return null;
        }

        return Carbon::parse($date.' 10:00:00', $now->getTimezone());
    }

    private function shouldMarkAbsent(School $school, int $studentRecordId, string $today, SchoolCalendar $calendar, Carbon $now): bool
    {
        $student = StudentRecord::query()->find($studentRecordId);

        if ($student === null || $student->status !== EnrollmentStatus::Active) {
            return false;
        }

        $section = $student->sectionOn($now);

        if ($calendar->closureOn((int) $school->id, $section?->id, $now) !== null) {
            return false;
        }

        $leave = StudentGuardianLeaveRequest::query()
            ->where('student_record_id', $studentRecordId)
            ->whereIn('status', [StudentGuardianLeaveStatus::Confirmed, StudentGuardianLeaveStatus::Pending])
            ->covering($today, $today)
            ->exists();

        if ($leave) {
            return false;
        }

        $programmeDay = AttendanceDay::query()
            ->where('school_id', $school->id)
            ->where('subject_type', 'student_record')
            ->where('subject_id', $studentRecordId)
            ->whereDate('attended_on', $today)
            ->exists();

        if ($programmeDay) {
            return false;
        }

        $daily = AttendanceRecord::query()
            ->where('student_record_id', $studentRecordId)
            ->where('register_key', 'daily')
            ->whereDate('attended_on', $today)
            ->first();

        if ($daily !== null && $daily->status !== AttendanceStatus::NotRecorded) {
            return false;
        }

        return true;
    }

    private function clock(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i:s');
        }

        $value = (string) $value;

        return strlen($value) === 5 ? $value.':00' : $value;
    }
}
