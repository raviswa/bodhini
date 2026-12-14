<?php

namespace App\Services\Programmes;

use App\Enums\ParticipationStatus;
use App\Models\ProgramBatch;
use App\Models\ProgramParticipation;
use App\Models\ProgramSession;
use App\Models\StudentRecord;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Refuse overlapping weekly session windows across a learner's running batches.
 */
class ProgramScheduleConflictChecker
{
    /**
     * @return list<array{batch: ProgramBatch, session: ProgramSession, other_batch: ProgramBatch, other_session: ProgramSession}>
     */
    public function conflicts(StudentRecord $enrollment, ProgramBatch $candidate): array
    {
        $candidateSessions = $this->activeSessions($candidate);

        if ($candidateSessions->isEmpty()) {
            return [];
        }

        $otherParticipations = ProgramParticipation::query()
            ->with(['batch.sessions', 'program'])
            ->where('student_record_id', $enrollment->id)
            ->where('school_id', $enrollment->school_id)
            ->whereIn('status', [ParticipationStatus::Requested, ParticipationStatus::Active])
            ->where(function ($query) use ($candidate): void {
                $query->whereNull('program_batch_id')
                    ->orWhere('program_batch_id', '!=', $candidate->id);
            })
            ->get();

        $conflicts = [];

        foreach ($otherParticipations as $participation) {
            $otherBatch = $participation->batch;

            if ($otherBatch === null) {
                continue;
            }

            $otherSessions = $this->activeSessions($otherBatch);

            foreach ($candidateSessions as $candidateSession) {
                foreach ($otherSessions as $otherSession) {
                    if ($this->sessionsOverlap($candidateSession, $otherSession)) {
                        $conflicts[] = [
                            'batch' => $candidate,
                            'session' => $candidateSession,
                            'other_batch' => $otherBatch,
                            'other_session' => $otherSession,
                        ];
                    }
                }
            }
        }

        return $conflicts;
    }

    public function hasConflict(StudentRecord $enrollment, ProgramBatch $candidate): bool
    {
        return $this->conflicts($enrollment, $candidate) !== [];
    }

    /**
     * @return Collection<int, ProgramSession>
     */
    private function activeSessions(ProgramBatch $batch): Collection
    {
        if ($batch->relationLoaded('sessions')) {
            return $batch->sessions->where('is_active', true)->values();
        }

        return $batch->sessions()->where('is_active', true)->get();
    }

    private function sessionsOverlap(ProgramSession $a, ProgramSession $b): bool
    {
        if ($a->weekday !== null && $b->weekday !== null && (int) $a->weekday !== (int) $b->weekday) {
            return false;
        }

        $aStart = $this->minutes($a->starts_at);
        $aEnd = $this->minutes($a->ends_at);
        $bStart = $this->minutes($b->starts_at);
        $bEnd = $this->minutes($b->ends_at);

        if ($aEnd <= $aStart) {
            $aEnd += 24 * 60;
        }

        if ($bEnd <= $bStart) {
            $bEnd += 24 * 60;
        }

        return $aStart < $bEnd && $bStart < $aEnd;
    }

    private function minutes(mixed $time): int
    {
        $string = $time instanceof CarbonInterface
            ? $time->format('H:i:s')
            : (string) $time;

        [$hour, $minute] = array_map('intval', explode(':', $string));

        return ($hour * 60) + $minute;
    }
}
