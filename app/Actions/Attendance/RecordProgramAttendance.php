<?php

namespace App\Actions\Attendance;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Finance\ConsumeSessionPackSession;
use App\Enums\AttendanceDayMode;
use App\Enums\AttendanceEventSource;
use App\Enums\AttendanceEventType;
use App\Enums\AuditAction;
use App\Enums\ProgramType;
use App\Models\AttendanceDay;
use App\Models\AttendanceEvent;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Attendance\AttendanceEngine;
use App\Services\Attendance\LegacyProgramAttendanceMirror;
use App\Services\Attendance\ProgrammeAttendanceResolver;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Record In/Out or categorical marks for a child against a resolved programme.
 */
class RecordProgramAttendance
{
    public function __construct(
        private ProgrammeAttendanceResolver $resolver,
        private AttendanceEngine $engine,
        private RecordAuditEvent $recordAuditEvent,
        private LegacyProgramAttendanceMirror $legacyMirror,
        private ConsumeSessionPackSession $consumeSessionPack,
        private QueueAttendanceWhatsapp $whatsapp,
    ) {}

    /**
     * @param  list<ProgramType>|null  $typeFilter
     * @return array{event: AttendanceEvent, day: AttendanceDay}|array{status: 'ambiguous', candidates: list<array{program_id: int, program_name: string}>}|array{status: 'none'}
     */
    public function record(
        StudentRecord $student,
        School $school,
        AttendanceEventType $eventType,
        ?int $programId = null,
        ?CarbonInterface $recordedAt = null,
        AttendanceEventSource $source = AttendanceEventSource::Manual,
        ?User $actor = null,
        ?array $typeFilter = null,
        AttendanceDayMode $mode = AttendanceDayMode::InOut,
        ?string $clientEventId = null,
        ?int $credentialId = null,
        ?array $meta = null,
    ): array {
        $actor ??= auth()->user();
        $at = $recordedAt ?? now();

        if ((int) $student->school_id !== (int) $school->id) {
            throw new InvalidArgumentException('That child is not on this campus.');
        }

        $resolved = $this->resolver->resolve(
            $student->id,
            $school->id,
            $at,
            $programId,
            $typeFilter,
        );

        if ($resolved['status'] === 'none') {
            return ['status' => 'none'];
        }

        if ($resolved['status'] === 'ambiguous') {
            return [
                'status' => 'ambiguous',
                'candidates' => array_map(fn (array $row): array => [
                    'program_id' => $row['program']->id,
                    'program_name' => $row['program']->name,
                ], $resolved['candidates']),
            ];
        }

        $result = $this->engine->apply($school, [
            'subject_type' => 'student_record',
            'subject_id' => $student->id,
            'program' => $resolved['program'],
            'participation' => $resolved['participation'],
            'event_type' => $eventType,
            'source' => $source,
            'recorded_at' => $at,
            'actor' => $actor,
            'mode' => $mode,
            'client_event_id' => $clientEventId,
            'credential_id' => $credentialId,
            'meta' => $meta,
        ]);

        $this->recordAuditEvent->record(
            AuditAction::ProgramAttendanceRecorded,
            $result['event'],
            [
                'program_id' => $resolved['program']->id,
                'event_type' => $eventType->value,
                'subject_id' => $student->id,
                'programme_scope_key' => $result['event']->programme_scope_key,
            ],
            $actor,
            $school,
        );

        $this->legacyMirror->sync($result['day']);

        if ($result['event']->wasRecentlyCreated) {
            $event = $result['event'];
            DB::afterCommit(function () use ($event): void {
                $this->whatsapp->forProgrammeEvent($event);
            });
        }

        if ($eventType === AttendanceEventType::CheckIn) {
            $participation = $resolved['participation'];
            $programType = $resolved['program']->type instanceof ProgramType
                ? $resolved['program']->type
                : ProgramType::tryFrom((string) $resolved['program']->type);

            if ($programType !== null && !$programType->isDayProgrammeAttendance()) {
                $this->consumeSessionPack->consume($participation);
            }
        }

        return $result;
    }
}
