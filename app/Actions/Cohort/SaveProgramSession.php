<?php

namespace App\Actions\Cohort;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Exceptions\InvalidValueException;
use App\Models\Facility;
use App\Models\Program;
use App\Models\ProgramBatch;
use App\Models\ProgramSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Weekly schedule windows for a programme batch.
 */
class SaveProgramSession
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{weekday: int|null, starts_at: string, ends_at: string, facility_id?: int|null, is_active?: bool}  $attributes
     *
     * @throws InvalidValueException
     */
    public function create(ProgramBatch $batch, array $attributes, User $actor): ProgramSession
    {
        return DB::transaction(function () use ($batch, $attributes, $actor): ProgramSession {
            $batch = ProgramBatch::query()->lockForUpdate()->findOrFail($batch->getKey());
            $this->refuseForeignFacility($batch, $attributes['facility_id'] ?? null);

            $session = ProgramSession::create([
                'school_id' => $batch->school_id,
                'program_id' => $batch->program_id,
                'program_batch_id' => $batch->id,
                'facility_id' => $attributes['facility_id'] ?? null,
                'weekday' => $attributes['weekday'],
                'starts_at' => $attributes['starts_at'],
                'ends_at' => $attributes['ends_at'],
                'is_active' => $attributes['is_active'] ?? true,
            ]);

            $program = Program::query()->findOrFail($batch->program_id);
            $this->audit->record(AuditAction::ProgramChanged, $program, [
                'session_id' => $session->id,
                'program_batch_id' => $batch->id,
                'session_created' => true,
            ], $actor);

            return $session;
        });
    }

    /**
     * @param  array{weekday: int|null, starts_at: string, ends_at: string, facility_id?: int|null, is_active: bool}  $attributes
     *
     * @throws InvalidValueException
     */
    public function update(ProgramSession $session, array $attributes, User $actor): ProgramSession
    {
        return DB::transaction(function () use ($session, $attributes, $actor): ProgramSession {
            $session = ProgramSession::query()->lockForUpdate()->findOrFail($session->getKey());
            $this->refuseForeignFacility($session->batch ?? ProgramBatch::query()->findOrFail($session->program_batch_id), $attributes['facility_id'] ?? null);

            $session->fill([
                'weekday' => $attributes['weekday'],
                'starts_at' => $attributes['starts_at'],
                'ends_at' => $attributes['ends_at'],
                'facility_id' => $attributes['facility_id'] ?? null,
                'is_active' => $attributes['is_active'],
            ]);

            if (!$session->isDirty()) {
                return $session;
            }

            $changed = array_keys($session->getDirty());
            $session->save();

            $program = Program::query()->findOrFail($session->program_id);
            $this->audit->record(AuditAction::ProgramChanged, $program, [
                'session_id' => $session->id,
                'session_changed' => $changed,
            ], $actor);

            return $session;
        });
    }

    public function delete(ProgramSession $session, User $actor): void
    {
        DB::transaction(function () use ($session, $actor): void {
            $session = ProgramSession::query()->lockForUpdate()->findOrFail($session->getKey());
            $program = Program::query()->findOrFail($session->program_id);
            $sessionId = $session->id;
            $session->delete();

            $this->audit->record(AuditAction::ProgramChanged, $program, [
                'session_id' => $sessionId,
                'session_deleted' => true,
            ], $actor);
        });
    }

    /**
     * @throws InvalidValueException
     */
    private function refuseForeignFacility(ProgramBatch $batch, ?int $facilityId): void
    {
        if ($facilityId === null) {
            return;
        }

        $belongs = Facility::query()
            ->whereKey($facilityId)
            ->where('school_id', $batch->school_id)
            ->exists();

        if (!$belongs) {
            throw new InvalidValueException('Choose a room that belongs to this school.');
        }
    }
}
