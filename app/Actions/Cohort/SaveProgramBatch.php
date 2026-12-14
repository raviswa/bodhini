<?php

namespace App\Actions\Cohort;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Exceptions\InvalidValueException;
use App\Models\Program;
use App\Models\ProgramBatch;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Open or update a named batch inside a programme.
 */
class SaveProgramBatch
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{name: string, capacity: int|null, is_active?: bool, starts_on?: string|null, ends_on?: string|null}  $attributes
     *
     * @throws InvalidValueException
     */
    public function create(Program $program, array $attributes, User $actor): ProgramBatch
    {
        try {
            return DB::transaction(function () use ($program, $attributes, $actor): ProgramBatch {
                School::query()->lockForUpdate()->findOrFail($program->school_id);
                $program = Program::query()->lockForUpdate()->findOrFail($program->getKey());
                $this->refuseATakenName($program, $attributes['name']);

                $batch = ProgramBatch::create([
                    'school_id' => $program->school_id,
                    'program_id' => $program->id,
                    'name' => $attributes['name'],
                    'capacity' => $attributes['capacity'] ?? null,
                    'is_active' => $attributes['is_active'] ?? true,
                    'starts_on' => $attributes['starts_on'] ?? null,
                    'ends_on' => $attributes['ends_on'] ?? null,
                ]);

                $this->audit->record(AuditAction::ProgramChanged, $program, [
                    'batch_id' => $batch->id,
                    'batch_created' => true,
                ], $actor);

                return $batch;
            });
        } catch (UniqueConstraintViolationException) {
            throw new InvalidValueException('This programme already has a batch with that name.');
        }
    }

    /**
     * @param  array{name: string, capacity: int|null, is_active: bool, starts_on?: string|null, ends_on?: string|null}  $attributes
     *
     * @throws InvalidValueException
     */
    public function update(ProgramBatch $batch, array $attributes, User $actor): ProgramBatch
    {
        try {
            return DB::transaction(function () use ($batch, $attributes, $actor): ProgramBatch {
                $batch = ProgramBatch::query()->lockForUpdate()->findOrFail($batch->getKey());
                $program = Program::query()->lockForUpdate()->findOrFail($batch->program_id);
                $this->refuseATakenName($program, $attributes['name'], $batch);

                $batch->fill([
                    'name' => $attributes['name'],
                    'capacity' => $attributes['capacity'],
                    'is_active' => $attributes['is_active'],
                    'starts_on' => $attributes['starts_on'] ?? null,
                    'ends_on' => $attributes['ends_on'] ?? null,
                ]);

                if (!$batch->isDirty()) {
                    return $batch;
                }

                $changed = array_keys($batch->getDirty());
                $batch->save();
                $this->audit->record(AuditAction::ProgramChanged, $program, [
                    'batch_id' => $batch->id,
                    'batch_changed' => $changed,
                ], $actor);

                return $batch;
            });
        } catch (UniqueConstraintViolationException) {
            throw new InvalidValueException('This programme already has a batch with that name.');
        }
    }

    /**
     * Ensure every programme has at least one batch named Default.
     */
    public function ensureDefault(Program $program, ?User $actor = null): ProgramBatch
    {
        $existing = ProgramBatch::query()
            ->where('program_id', $program->id)
            ->orderBy('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return $this->create($program, [
            'name' => 'Default',
            'capacity' => null,
            'is_active' => true,
        ], $actor ?? auth()->user());
    }

    /**
     * @throws InvalidValueException
     */
    private function refuseATakenName(Program $program, string $name, ?ProgramBatch $ignore = null): void
    {
        $isTaken = ProgramBatch::query()
            ->where('program_id', $program->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists();

        if ($isTaken) {
            throw new InvalidValueException('This programme already has a batch with that name.');
        }
    }
}
