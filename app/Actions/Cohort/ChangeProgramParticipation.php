<?php

namespace App\Actions\Cohort;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\EnrollmentStatus;
use App\Enums\ParticipationStatus;
use App\Exceptions\InvalidValueException;
use App\Models\Program;
use App\Models\ProgramBatch;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Programmes\BatchSeats;
use App\Services\Programmes\ParticipationPrimary;
use App\Services\Programmes\ProgramScheduleConflictChecker;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Put a student into a programme batch and move their place through its states.
 *
 * Taking part never touches enrollment. A student who leaves a club is still
 * a student.
 */
class ChangeProgramParticipation
{
    public function __construct(
        private RecordAuditEvent $audit,
        private BatchSeats $seats,
        private ProgramScheduleConflictChecker $conflicts,
        private SaveProgramBatch $batches,
        private ParticipationPrimary $primary,
    ) {}

    /**
     * Give a student a place in a batch.
     *
     * When the batch is full, the learner is waitlisted instead of joining.
     *
     * @throws InvalidValueException when the programme is closed, in another school, or the enrollment is closed
     */
    public function join(
        Program $program,
        StudentRecord $enrollment,
        CarbonInterface|string|null $startsOn = null,
        ?User $staff = null,
        ?string $schedule = null,
        ?User $actor = null,
        ?ProgramBatch $batch = null,
        bool $enqueueWhenFull = true,
        bool $activate = false,
    ): ProgramParticipation {
        if ($program->school_id !== $enrollment->school_id) {
            throw new InvalidValueException('A student can only join a programme in their own school.');
        }

        $waitlist = null;

        try {
            return DB::transaction(function () use ($program, $enrollment, $startsOn, $staff, $schedule, $actor, $batch, $enqueueWhenFull, $activate, &$waitlist): ProgramParticipation {
                $program = Program::query()->lockForUpdate()->findOrFail($program->getKey());
                $this->refuseAClosedDoor($program, $enrollment);

                $batch ??= $this->batches->ensureDefault($program, $actor);
                $batch = ProgramBatch::query()->lockForUpdate()->findOrFail($batch->getKey());

                if ((int) $batch->program_id !== (int) $program->id) {
                    throw new InvalidValueException('That batch does not belong to this programme.');
                }

                if (!$batch->is_active) {
                    throw new InvalidValueException('This batch is closed.');
                }

                $running = $this->runningPlace($program, $enrollment);

                if ($running !== null) {
                    return $running;
                }

                if ($this->conflicts->hasConflict($enrollment, $batch)) {
                    throw new InvalidValueException('That batch overlaps another programme the learner already attends.');
                }

                if ($this->seats->isFull($batch, $enrollment)) {
                    if (!$enqueueWhenFull) {
                        throw new InvalidValueException('This batch is full.');
                    }

                    $waitlist = [$batch, $enrollment, $actor];

                    throw new InvalidValueException('This batch is full. The learner was added to the waitlist.');
                }

                $participation = ProgramParticipation::create([
                    'school_id' => $program->school_id,
                    'program_id' => $program->id,
                    'program_batch_id' => $batch->id,
                    'student_record_id' => $enrollment->id,
                    'status' => $activate ? ParticipationStatus::Active : ParticipationStatus::Requested,
                    'starts_on' => Carbon::parse($startsOn ?? school_today()),
                    'schedule' => $schedule,
                    'staff_id' => $staff?->id,
                    'academic_year_id' => current_academic_year_id(),
                ]);

                $this->audit->record(AuditAction::ProgramParticipationChanged, $program, [
                    'participation_id' => $participation->id,
                    'program_batch_id' => $batch->id,
                    'student_record_id' => $enrollment->id,
                    'status' => $participation->status->value,
                ], $actor);

                $this->primary->reconcile($enrollment);

                // Reload defaults such as is_primary without dropping wasRecentlyCreated,
                // which the programme screen uses to tell a new place from one already held.
                $participation->refresh();

                return $participation;
            });
        } catch (InvalidValueException $exception) {
            if ($waitlist !== null) {
                [$batch, $enrollment, $actor] = $waitlist;
                app(ManageProgramBatchWaitlist::class)->enqueue($batch, $enrollment, actor: $actor);
            }

            throw $exception;
        }
    }

    /**
     * Move a place to another state.
     *
     * A caller that showed the place earlier passes the state it showed. When
     * somebody else moved the place since, nothing is written.
     *
     * @throws InvalidValueException when the state cannot follow the current one, or somebody else moved it first
     */
    public function changeStatus(
        ProgramParticipation $participation,
        ParticipationStatus $status,
        ?string $note = null,
        ?ParticipationStatus $seen = null,
        ?User $actor = null,
    ): ProgramParticipation {
        return DB::transaction(function () use ($participation, $status, $note, $seen, $actor): ProgramParticipation {
            $program = Program::query()->lockForUpdate()->findOrFail($participation->program_id);
            $participation = ProgramParticipation::query()->lockForUpdate()->findOrFail($participation->getKey());
            $current = $participation->status;

            if ($seen !== null && $current !== $seen) {
                throw new InvalidValueException("Somebody else already moved this place to {$current->label()}.");
            }

            if ($current === $status) {
                return $participation;
            }

            if (!$current->canMoveTo($status)) {
                throw new InvalidValueException("A place cannot move from {$current->label()} to {$status->label()}.");
            }

            if ($status->isRunning() && !$current->isRunning()) {
                $enrollment = StudentRecord::query()->findOrFail($participation->student_record_id);
                $this->refuseAClosedDoor($program, $enrollment);

                if ($this->runningPlace($program, $enrollment) !== null) {
                    throw new InvalidValueException('The learner already holds another place in this programme.');
                }

                if ($participation->program_batch_id !== null) {
                    $batch = ProgramBatch::query()->lockForUpdate()->findOrFail($participation->program_batch_id);

                    if ($this->conflicts->hasConflict($enrollment, $batch)) {
                        throw new InvalidValueException('That batch overlaps another programme the learner already attends.');
                    }

                    if ($this->seats->isFull($batch, $enrollment)) {
                        throw new InvalidValueException('This batch is full.');
                    }
                }
            }

            $freedSeat = $current->isRunning() && !$status->isRunning();

            $participation->status = $status;
            $participation->note = $note ?? $participation->note;

            if (!$status->isRunning() && $participation->ends_on === null) {
                $participation->ends_on = $participation->starts_on !== null && $participation->starts_on->isFuture() ? $participation->starts_on : school_today();
            }

            if ($status->isRunning()) {
                $participation->ends_on = null;
            }

            if (!$status->isRunning()) {
                $participation->is_primary = false;
            }

            $participation->save();

            $this->audit->record(AuditAction::ProgramParticipationChanged, $program, [
                'participation_id' => $participation->id,
                'student_record_id' => $participation->student_record_id,
                'from' => $current->value,
                'status' => $status->value,
            ], $actor);

            $enrollment = StudentRecord::query()->find($participation->student_record_id);

            if ($enrollment !== null) {
                $this->primary->reconcile($enrollment);
            }

            if ($freedSeat && $participation->program_batch_id !== null) {
                $batch = ProgramBatch::query()->find($participation->program_batch_id);

                if ($batch !== null) {
                    try {
                        app(ManageProgramBatchWaitlist::class)->promoteNext($batch, $actor);
                    } catch (InvalidValueException) {
                        // No free seat or empty waitlist after race — fine.
                    }
                }
            }

            return $participation;
        });
    }

    /**
     * Withdraw the learner from every place they still hold at one campus.
     *
     * @return int the number of places ended
     */
    public function withdrawFromSchool(
        StudentRecord $enrollment,
        int $schoolId,
        string $note,
        ?User $actor = null,
        bool $finished = false,
    ): int {
        $places = ProgramParticipation::query()
            ->inSchool($schoolId)
            ->where('student_record_id', $enrollment->id)
            ->running()
            ->get();

        foreach ($places as $place) {
            $ending = $finished && $place->status === ParticipationStatus::Active ? ParticipationStatus::Completed : ParticipationStatus::Withdrawn;

            $this->changeStatus($place, $ending, $note, actor: $actor);
        }

        return $places->count();
    }

    /**
     * @throws InvalidValueException
     */
    private function refuseAClosedDoor(Program $program, StudentRecord $enrollment): void
    {
        if ($program->school_id !== $enrollment->school_id) {
            throw new InvalidValueException('A student can only join a programme in their own school.');
        }

        if (!$program->is_active) {
            throw new InvalidValueException('This programme is closed.');
        }

        if ($enrollment->status !== EnrollmentStatus::Active) {
            throw new InvalidValueException('A programme needs an active enrollment.');
        }
    }

    private function runningPlace(Program $program, StudentRecord $enrollment): ?ProgramParticipation
    {
        return ProgramParticipation::query()
            ->where('program_id', $program->id)
            ->where('student_record_id', $enrollment->id)
            ->running()
            ->first();
    }
}
