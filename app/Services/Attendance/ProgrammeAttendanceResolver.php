<?php

namespace App\Services\Attendance;

use App\Enums\ParticipationStatus;
use App\Enums\ProgramType;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\ProgramSession;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Choose which programme a child scan belongs to without a campus-wide mode switch.
 *
 * Order: schedule window → single active participation → refuse with candidates.
 */
class ProgrammeAttendanceResolver
{
    /**
     * @param  list<ProgramType>|null  $typeFilter  Limit candidates (day vs enrichment screens).
     * @return array{status: 'resolved', program: Program, participation: ProgramParticipation}|array{status: 'ambiguous', candidates: list<array{program: Program, participation: ProgramParticipation}>}|array{status: 'none'}
     */
    public function resolve(
        int $studentRecordId,
        int $schoolId,
        CarbonInterface $at,
        ?int $explicitProgramId = null,
        ?array $typeFilter = null,
    ): array {
        $participations = $this->activeParticipations($studentRecordId, $schoolId, $at, $typeFilter);

        if ($explicitProgramId !== null) {
            $match = $participations->first(
                fn (ProgramParticipation $row): bool => (int) $row->program_id === $explicitProgramId
            );

            if ($match === null) {
                throw new InvalidArgumentException('That child is not active in the chosen programme.');
            }

            return [
                'status' => 'resolved',
                'program' => $match->program,
                'participation' => $match,
            ];
        }

        if ($participations->isEmpty()) {
            return ['status' => 'none'];
        }

        $inWindow = $participations->filter(function (ProgramParticipation $row) use ($at): bool {
            $sessions = $this->sessionsFor($row);

            if ($sessions->isEmpty()) {
                return false;
            }

            return $sessions->contains(fn (ProgramSession $session): bool => $session->covers($at));
        });

        if ($inWindow->count() === 1) {
            $row = $inWindow->first();

            return [
                'status' => 'resolved',
                'program' => $row->program,
                'participation' => $row,
            ];
        }

        if ($inWindow->count() > 1) {
            return [
                'status' => 'ambiguous',
                'candidates' => $this->candidateList($inWindow),
            ];
        }

        if ($participations->count() === 1) {
            $row = $participations->first();

            return [
                'status' => 'resolved',
                'program' => $row->program,
                'participation' => $row,
            ];
        }

        return [
            'status' => 'ambiguous',
            'candidates' => $this->candidateList($participations),
        ];
    }

    /**
     * @param  list<ProgramType>|null  $typeFilter
     * @return Collection<int, ProgramParticipation>
     */
    private function activeParticipations(
        int $studentRecordId,
        int $schoolId,
        CarbonInterface $at,
        ?array $typeFilter,
    ): Collection {
        $day = $at->toDateString();

        $query = ProgramParticipation::query()
            ->with(['program.sessions', 'batch.sessions'])
            ->where('school_id', $schoolId)
            ->where('student_record_id', $studentRecordId)
            ->where('status', ParticipationStatus::Active)
            ->where(function ($q) use ($day): void {
                $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $day);
            })
            ->where(function ($q) use ($day): void {
                $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $day);
            });

        if ($typeFilter !== null && $typeFilter !== []) {
            $values = array_map(fn (ProgramType $type): string => $type->value, $typeFilter);
            $query->whereHas('program', fn ($q) => $q->whereIn('type', $values)->where('is_active', true));
        } else {
            $query->whereHas('program', fn ($q) => $q->where('is_active', true));
        }

        return $query->get();
    }

    /**
     * @return Collection<int, ProgramSession>
     */
    private function sessionsFor(ProgramParticipation $row): Collection
    {
        if ($row->batch !== null) {
            $batchSessions = $row->batch->sessions->where('is_active', true)->values();

            if ($batchSessions->isNotEmpty()) {
                return $batchSessions;
            }
        }

        return $row->program->sessions->where('is_active', true)->values();
    }

    /**
     * @param  Collection<int, ProgramParticipation>  $rows
     * @return list<array{program: Program, participation: ProgramParticipation}>
     */
    private function candidateList(Collection $rows): array
    {
        return $rows->map(fn (ProgramParticipation $row): array => [
            'program' => $row->program,
            'participation' => $row,
        ])->values()->all();
    }
}
