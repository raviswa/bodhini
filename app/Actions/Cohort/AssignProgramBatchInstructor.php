<?php

namespace App\Actions\Cohort;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\ProgramBatchInstructorRole;
use App\Exceptions\InvalidValueException;
use App\Models\Program;
use App\Models\ProgramBatch;
use App\Models\ProgramBatchInstructor;
use App\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Attach or remove instructors (including visiting staff) on a programme batch.
 */
class AssignProgramBatchInstructor
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @throws InvalidValueException
     */
    public function assign(
        ProgramBatch $batch,
        User $instructor,
        ProgramBatchInstructorRole $role = ProgramBatchInstructorRole::Lead,
        ?User $actor = null,
    ): ProgramBatchInstructor {
        return DB::transaction(function () use ($batch, $instructor, $role, $actor): ProgramBatchInstructor {
            $batch = ProgramBatch::query()->lockForUpdate()->findOrFail($batch->getKey());

            $worksHere = SchoolMembership::query()
                ->where('school_id', $batch->school_id)
                ->where('user_id', $instructor->id)
                ->active()
                ->exists();

            if (!$worksHere) {
                throw new InvalidValueException('Choose somebody who works in this school.');
            }

            $row = ProgramBatchInstructor::query()->updateOrCreate(
                [
                    'program_batch_id' => $batch->id,
                    'user_id' => $instructor->id,
                ],
                [
                    'school_id' => $batch->school_id,
                    'role' => $role,
                ],
            );

            $program = Program::query()->findOrFail($batch->program_id);
            $this->audit->record(AuditAction::ProgramChanged, $program, [
                'program_batch_id' => $batch->id,
                'instructor_id' => $instructor->id,
                'instructor_role' => $role->value,
                'instructor_assigned' => true,
            ], $actor);

            return $row;
        });
    }

    public function remove(ProgramBatchInstructor $assignment, ?User $actor = null): void
    {
        DB::transaction(function () use ($assignment, $actor): void {
            $assignment = ProgramBatchInstructor::query()->lockForUpdate()->findOrFail($assignment->getKey());
            $batch = ProgramBatch::query()->findOrFail($assignment->program_batch_id);
            $program = Program::query()->findOrFail($batch->program_id);
            $instructorId = $assignment->user_id;
            $assignment->delete();

            $this->audit->record(AuditAction::ProgramChanged, $program, [
                'program_batch_id' => $batch->id,
                'instructor_id' => $instructorId,
                'instructor_removed' => true,
            ], $actor);
        });
    }
}
