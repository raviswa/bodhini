<?php

namespace App\Actions\Identity;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Exceptions\InvalidValueException;
use App\Models\AuthorisedPickup;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Add or update a named pickup person for a learner's enrollment here.
 */
class SaveAuthorisedPickup
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{name: string, phone?: string|null, relationship?: string|null, notes?: string|null}  $attributes
     *
     * @throws InvalidValueException
     */
    public function create(StudentRecord $enrollment, array $attributes, User $actor): AuthorisedPickup
    {
        return DB::transaction(function () use ($enrollment, $attributes, $actor): AuthorisedPickup {
            $this->refuseAnotherCampus($enrollment);

            $pickup = AuthorisedPickup::query()->create([
                'school_id' => $enrollment->school_id,
                'student_record_id' => $enrollment->id,
                'name' => trim($attributes['name']),
                'phone' => isset($attributes['phone']) && $attributes['phone'] !== ''
                    ? trim((string) $attributes['phone'])
                    : null,
                'relationship' => isset($attributes['relationship']) && $attributes['relationship'] !== ''
                    ? trim((string) $attributes['relationship'])
                    : null,
                'notes' => isset($attributes['notes']) && $attributes['notes'] !== ''
                    ? trim((string) $attributes['notes'])
                    : null,
            ]);

            $this->audit->record(AuditAction::AuthorisedPickupChanged, $pickup, ['created' => true], $actor);

            return $pickup;
        });
    }

    /**
     * @param  array{name: string, phone?: string|null, relationship?: string|null, notes?: string|null}  $attributes
     *
     * @throws InvalidValueException
     */
    public function update(AuthorisedPickup $pickup, array $attributes, User $actor): AuthorisedPickup
    {
        return DB::transaction(function () use ($pickup, $attributes, $actor): AuthorisedPickup {
            $pickup = AuthorisedPickup::query()->lockForUpdate()->findOrFail($pickup->getKey());
            $this->refuseAnotherCampus($pickup->studentRecord);

            $pickup->fill([
                'name' => trim($attributes['name']),
                'phone' => isset($attributes['phone']) && $attributes['phone'] !== ''
                    ? trim((string) $attributes['phone'])
                    : null,
                'relationship' => isset($attributes['relationship']) && $attributes['relationship'] !== ''
                    ? trim((string) $attributes['relationship'])
                    : null,
                'notes' => isset($attributes['notes']) && $attributes['notes'] !== ''
                    ? trim((string) $attributes['notes'])
                    : null,
            ]);

            if (!$pickup->isDirty()) {
                return $pickup;
            }

            $pickup->save();

            $this->audit->record(AuditAction::AuthorisedPickupChanged, $pickup, ['created' => false], $actor);

            return $pickup;
        });
    }

    /**
     * @throws InvalidValueException when the enrollment is not at the working school
     */
    private function refuseAnotherCampus(?StudentRecord $enrollment): void
    {
        if ($enrollment === null || $enrollment->school_id !== current_school_id()) {
            throw new InvalidValueException('This learner does not attend this school.');
        }
    }
}
