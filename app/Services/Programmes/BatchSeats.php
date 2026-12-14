<?php

namespace App\Services\Programmes;

use App\Enums\ParticipationStatus;
use App\Models\ProgramBatch;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;

/**
 * Count running places for a programme batch capacity check.
 *
 * Waitlist entries do not occupy seats until they are promoted.
 */
class BatchSeats
{
    /**
     * @param  StudentRecord|null  $except  a learner already holding a place, left out of the count
     */
    public function taken(ProgramBatch $batch, ?StudentRecord $except = null): int
    {
        return ProgramParticipation::query()
            ->where('program_batch_id', $batch->id)
            ->whereIn('status', [ParticipationStatus::Requested, ParticipationStatus::Active])
            ->when($except !== null, fn ($query) => $query->where('student_record_id', '!=', $except->id))
            ->count();
    }

    /**
     * A batch without a capacity is never full.
     */
    public function isFull(ProgramBatch $batch, ?StudentRecord $except = null): bool
    {
        return $batch->capacity !== null && $this->taken($batch, $except) >= $batch->capacity;
    }

    public function remaining(ProgramBatch $batch, ?StudentRecord $except = null): ?int
    {
        if ($batch->capacity === null) {
            return null;
        }

        return max(0, $batch->capacity - $this->taken($batch, $except));
    }
}
