<?php

namespace App\Actions\Cohort;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\EnrollmentStatus;
use App\Enums\ProgramBatchWaitlistStatus;
use App\Exceptions\InvalidValueException;
use App\Models\Program;
use App\Models\ProgramBatch;
use App\Models\ProgramBatchWaitlistEntry;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Programmes\BatchSeats;
use App\Services\Programmes\ProgramScheduleConflictChecker;
use Illuminate\Support\Facades\DB;

/**
 * Queue learners for a full batch and promote them when a seat opens.
 */
class ManageProgramBatchWaitlist
{
    public function __construct(
        private RecordAuditEvent $audit,
        private BatchSeats $seats,
        private ChangeProgramParticipation $participations,
        private ProgramScheduleConflictChecker $conflicts,
    ) {}

    /**
     * @throws InvalidValueException
     */
    public function enqueue(ProgramBatch $batch, StudentRecord $enrollment, ?string $note = null, ?User $actor = null): ProgramBatchWaitlistEntry
    {
        return DB::transaction(function () use ($batch, $enrollment, $note, $actor): ProgramBatchWaitlistEntry {
            $batch = ProgramBatch::query()->lockForUpdate()->findOrFail($batch->getKey());
            $program = Program::query()->findOrFail($batch->program_id);

            if ($batch->school_id !== $enrollment->school_id) {
                throw new InvalidValueException('A student can only wait for a batch in their own school.');
            }

            if (!$batch->is_active || !$program->is_active) {
                throw new InvalidValueException('This batch is closed.');
            }

            if ($enrollment->status !== EnrollmentStatus::Active) {
                throw new InvalidValueException('A programme waitlist needs an active enrollment.');
            }

            $existingPlace = ProgramParticipation::query()
                ->where('program_id', $program->id)
                ->where('student_record_id', $enrollment->id)
                ->running()
                ->first();

            if ($existingPlace !== null) {
                throw new InvalidValueException('The learner already has a place in this programme.');
            }

            $open = ProgramBatchWaitlistEntry::query()
                ->where('program_batch_id', $batch->id)
                ->where('student_record_id', $enrollment->id)
                ->open()
                ->first();

            if ($open !== null) {
                return $open;
            }

            $position = (int) ProgramBatchWaitlistEntry::query()
                ->where('program_batch_id', $batch->id)
                ->open()
                ->max('position') + 1;

            $entry = ProgramBatchWaitlistEntry::create([
                'school_id' => $batch->school_id,
                'program_batch_id' => $batch->id,
                'student_record_id' => $enrollment->id,
                'status' => ProgramBatchWaitlistStatus::Pending,
                'position' => $position,
                'requested_at' => now(),
                'note' => $note,
            ]);

            $this->audit->record(AuditAction::ProgramParticipationChanged, $program, [
                'waitlist_entry_id' => $entry->id,
                'program_batch_id' => $batch->id,
                'student_record_id' => $enrollment->id,
                'waitlist' => 'enqueued',
            ], $actor);

            return $entry;
        });
    }

    /**
     * @throws InvalidValueException
     */
    public function withdraw(ProgramBatchWaitlistEntry $entry, ?User $actor = null): ProgramBatchWaitlistEntry
    {
        return DB::transaction(function () use ($entry, $actor): ProgramBatchWaitlistEntry {
            $entry = ProgramBatchWaitlistEntry::query()->lockForUpdate()->findOrFail($entry->getKey());

            if (!$entry->status->isOpen()) {
                return $entry;
            }

            $entry->status = ProgramBatchWaitlistStatus::Withdrawn;
            $entry->save();

            $batch = ProgramBatch::query()->findOrFail($entry->program_batch_id);
            $program = Program::query()->findOrFail($batch->program_id);

            $this->audit->record(AuditAction::ProgramParticipationChanged, $program, [
                'waitlist_entry_id' => $entry->id,
                'program_batch_id' => $batch->id,
                'student_record_id' => $entry->student_record_id,
                'waitlist' => 'withdrawn',
            ], $actor);

            return $entry;
        });
    }

    /**
     * Promote the next pending learner into a seat when capacity allows.
     *
     * @throws InvalidValueException
     */
    public function promoteNext(ProgramBatch $batch, ?User $actor = null): ?ProgramParticipation
    {
        return DB::transaction(function () use ($batch, $actor): ?ProgramParticipation {
            $batch = ProgramBatch::query()->lockForUpdate()->findOrFail($batch->getKey());

            if ($this->seats->isFull($batch)) {
                throw new InvalidValueException('This batch has no free seats.');
            }

            $entry = ProgramBatchWaitlistEntry::query()
                ->where('program_batch_id', $batch->id)
                ->open()
                ->orderBy('position')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($entry === null) {
                return null;
            }

            $enrollment = StudentRecord::query()->findOrFail($entry->student_record_id);

            if ($this->conflicts->hasConflict($enrollment, $batch)) {
                $entry->status = ProgramBatchWaitlistStatus::Withdrawn;
                $entry->note = trim(($entry->note ? $entry->note.' ' : '').'Skipped: schedule conflict.');
                $entry->save();

                return $this->promoteNext($batch, $actor);
            }

            $place = $this->participations->join(
                program: $batch->program()->firstOrFail(),
                enrollment: $enrollment,
                batch: $batch,
                actor: $actor,
                enqueueWhenFull: false,
            );

            $entry->status = ProgramBatchWaitlistStatus::Promoted;
            $entry->save();

            return $place;
        });
    }
}
