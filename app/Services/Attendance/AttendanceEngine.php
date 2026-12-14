<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceDayMode;
use App\Enums\AttendanceDayStatus;
use App\Enums\AttendanceEventSource;
use App\Enums\AttendanceEventType;
use App\Models\AttendanceDay;
use App\Models\AttendanceEvent;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\School;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Append attendance events and rebuild derived attendance_days for one programme scope.
 */
class AttendanceEngine
{
    /**
     * @param  array{
     *     subject_type: string,
     *     subject_id: int,
     *     program?: ?Program,
     *     programme_scope_key?: ?string,
     *     participation?: ?ProgramParticipation,
     *     event_type: AttendanceEventType,
     *     source?: AttendanceEventSource,
     *     recorded_at?: ?CarbonInterface,
     *     credential_id?: ?int,
     *     client_event_id?: ?string,
     *     reason?: ?string,
     *     meta?: ?array<string, mixed>,
     *     actor?: ?User,
     *     mode?: AttendanceDayMode,
     * }  $input
     * @return array{event: AttendanceEvent, day: AttendanceDay}
     */
    public function apply(School $school, array $input): array
    {
        $organizationId = $school->organization_id;

        if ($organizationId === null) {
            throw new RuntimeException('A campus must belong to an organization before programme attendance can be recorded.');
        }

        $program = $input['program'] ?? null;
        $participation = $input['participation'] ?? null;
        $scopeKey = $input['programme_scope_key']
            ?? ($participation instanceof ProgramParticipation
                ? ProgrammeScopeKey::forParticipation($participation->program_batch_id, (int) $participation->program_id)
                : null)
            ?? ($program instanceof Program ? ProgrammeScopeKey::forProgram($program->id) : null);

        if ($scopeKey === null || $scopeKey === '') {
            throw new InvalidArgumentException('A programme scope is required to record attendance.');
        }

        $eventType = $input['event_type'];
        $recordedAt = Carbon::parse($input['recorded_at'] ?? now());
        $clientEventId = $input['client_event_id'] ?? null;
        $mode = $input['mode'] ?? AttendanceDayMode::InOut;

        if ($clientEventId !== null) {
            $existing = AttendanceEvent::query()
                ->where('organization_id', $organizationId)
                ->where('client_event_id', $clientEventId)
                ->first();

            if ($existing !== null) {
                $day = $this->recompute(
                    $school,
                    $input['subject_type'],
                    (int) $input['subject_id'],
                    $scopeKey,
                    $recordedAt->toDateString(),
                    $mode,
                    $program?->id,
                );

                return ['event' => $existing, 'day' => $day];
            }
        }

        return DB::transaction(function () use ($school, $organizationId, $input, $program, $eventType, $recordedAt, $scopeKey, $clientEventId, $mode): array {
            $event = AttendanceEvent::query()->create([
                'organization_id' => $organizationId,
                'school_id' => $school->id,
                'subject_type' => $input['subject_type'],
                'subject_id' => $input['subject_id'],
                'program_id' => $program?->id,
                'program_participation_id' => $input['participation']?->id,
                'programme_scope_key' => $scopeKey,
                'credential_id' => $input['credential_id'] ?? null,
                'event_type' => $eventType,
                'source' => $input['source'] ?? AttendanceEventSource::Manual,
                'recorded_at' => $recordedAt,
                'received_at' => now(),
                'actor_id' => $input['actor']?->id ?? auth()->id(),
                'reason' => $input['reason'] ?? null,
                'client_event_id' => $clientEventId,
                'meta' => $input['meta'] ?? null,
            ]);

            $day = $this->recompute(
                $school,
                $input['subject_type'],
                (int) $input['subject_id'],
                $scopeKey,
                $recordedAt->toDateString(),
                $mode,
                $program?->id,
            );

            return ['event' => $event, 'day' => $day->fresh()];
        });
    }

    public function recompute(
        School $school,
        string $subjectType,
        int $subjectId,
        string $scopeKey,
        string $attendedOn,
        AttendanceDayMode $mode = AttendanceDayMode::InOut,
        ?int $programId = null,
    ): AttendanceDay {
        $organizationId = $school->organization_id;

        if ($organizationId === null) {
            throw new RuntimeException('A campus must belong to an organization.');
        }

        $events = AttendanceEvent::query()
            ->where('school_id', $school->id)
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->where('programme_scope_key', $scopeKey)
            ->whereDate('recorded_at', $attendedOn)
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get();

        $voidedIds = $events
            ->where('event_type', AttendanceEventType::Void)
            ->map(fn (AttendanceEvent $e) => $e->meta['voids_event_id'] ?? null)
            ->filter()
            ->all();

        $active = $events->reject(
            fn (AttendanceEvent $e): bool => $e->event_type === AttendanceEventType::Void
                || in_array($e->id, $voidedIds, true)
        )->values();

        $firstIn = null;
        $lastOut = null;
        $openIn = null;
        $totalMinutes = 0;
        $status = AttendanceDayStatus::NotRecorded;
        $lastEventId = $active->last()?->id;

        if ($mode === AttendanceDayMode::PresentAbsent) {
            foreach ($active as $event) {
                $status = match ($event->event_type) {
                    AttendanceEventType::MarkPresent => AttendanceDayStatus::Present,
                    AttendanceEventType::MarkAbsent => AttendanceDayStatus::Absent,
                    AttendanceEventType::MarkLate => AttendanceDayStatus::Late,
                    AttendanceEventType::CheckIn => AttendanceDayStatus::Present,
                    default => $status,
                };
                $lastEventId = $event->id;
            }
        } else {
            foreach ($active as $event) {
                if ($event->event_type === AttendanceEventType::CheckIn) {
                    if ($openIn !== null) {
                        $totalMinutes += max(0, (int) $openIn->diffInMinutes($event->recorded_at));
                        $lastOut = $event->recorded_at;
                    }
                    $firstIn ??= $event->recorded_at;
                    $openIn = $event->recorded_at;
                }

                if ($event->event_type === AttendanceEventType::CheckOut) {
                    if ($openIn !== null) {
                        $totalMinutes += max(0, (int) $openIn->diffInMinutes($event->recorded_at));
                        $lastOut = $event->recorded_at;
                        $openIn = null;
                    } else {
                        $lastOut = $event->recorded_at;
                    }
                }

                if (in_array($event->event_type, [
                    AttendanceEventType::MarkPresent,
                    AttendanceEventType::MarkLate,
                ], true)) {
                    $status = $event->event_type === AttendanceEventType::MarkLate
                        ? AttendanceDayStatus::Late
                        : AttendanceDayStatus::Present;
                }

                if ($event->event_type === AttendanceEventType::MarkAbsent) {
                    $status = AttendanceDayStatus::Absent;
                }

                $lastEventId = $event->id;
            }

            if ($openIn !== null) {
                $status = AttendanceDayStatus::StillOnPremises;
            } elseif ($firstIn !== null && $lastOut !== null) {
                $status = AttendanceDayStatus::Present;
            } elseif ($firstIn !== null) {
                $status = AttendanceDayStatus::Partial;
            }
        }

        return AttendanceDay::query()->updateOrCreate(
            [
                'school_id' => $school->id,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'attended_on' => $attendedOn,
                'programme_scope_key' => $scopeKey,
            ],
            [
                'organization_id' => $organizationId,
                'program_id' => $programId,
                'mode_snapshot' => $mode,
                'status' => $status,
                'first_in_at' => $firstIn,
                'last_out_at' => $lastOut,
                'total_minutes' => (int) $totalMinutes,
                'open_check_in_at' => $openIn,
                'derived_from_event_id' => $lastEventId,
            ],
        );
    }
}
