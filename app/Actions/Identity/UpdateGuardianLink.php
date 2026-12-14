<?php

namespace App\Actions\Identity;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\GuardianConsentKind;
use App\Exceptions\InvalidValueException;
use App\Models\ParentRecord;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Update metadata on an existing guardian–learner link at the working school.
 */
class UpdateGuardianLink
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{relationship?: string|null, is_fee_payer?: bool}  $attributes
     *
     * @throws InvalidValueException
     */
    public function update(User $guardian, User $learner, array $attributes, User $actor): void
    {
        DB::transaction(function () use ($guardian, $learner, $attributes, $actor): void {
            $parentRecord = $this->lockedParentRecord($guardian);
            $this->refuseALearnerOfAnotherSchool($learner);

            if (!$parentRecord->students()->whereKey($learner->getKey())->exists()) {
                throw new InvalidValueException('This guardian is not linked to the learner.');
            }

            $updates = [];

            if (array_key_exists('relationship', $attributes)) {
                $updates['relationship'] = $attributes['relationship'] !== '' ? $attributes['relationship'] : null;
            }

            if (($attributes['is_fee_payer'] ?? false) === true) {
                DB::table('parent_record_user')
                    ->where('user_id', $learner->getKey())
                    ->update(['is_fee_payer' => false]);

                $updates['is_fee_payer'] = true;
            } elseif (array_key_exists('is_fee_payer', $attributes)) {
                $updates['is_fee_payer'] = false;
            }

            if ($updates === []) {
                return;
            }

            $parentRecord->students()->updateExistingPivot($learner->getKey(), $updates);

            $this->audit->record(AuditAction::GuardianLinkChanged, $guardian, [
                'learner_id' => $learner->getKey(),
                'metadata' => $updates,
            ], $actor);
        });
    }

    /**
     * @throws InvalidValueException
     */
    public function recordConsent(
        User $guardian,
        User $learner,
        GuardianConsentKind $kind,
        User $actor,
        bool $granted,
    ): void {
        DB::transaction(function () use ($guardian, $learner, $kind, $actor, $granted): void {
            $parentRecord = $this->lockedParentRecord($guardian);
            $this->refuseALearnerOfAnotherSchool($learner);

            if (!$parentRecord->students()->whereKey($learner->getKey())->exists()) {
                throw new InvalidValueException('This guardian is not linked to the learner.');
            }

            $updates = match ($kind) {
                GuardianConsentKind::PhotoOnId => $granted
                    ? ['consent_photo_on_id_at' => now(), 'consent_photo_on_id_by' => $actor->getKey()]
                    : ['consent_photo_on_id_at' => null, 'consent_photo_on_id_by' => null],
                GuardianConsentKind::HealthShare => $granted
                    ? ['consent_health_share_at' => now(), 'consent_health_share_by' => $actor->getKey()]
                    : ['consent_health_share_at' => null, 'consent_health_share_by' => null],
            };

            $parentRecord->students()->updateExistingPivot($learner->getKey(), $updates);

            $this->audit->record(AuditAction::GuardianLinkChanged, $guardian, [
                'learner_id' => $learner->getKey(),
                'consent' => $kind->value,
                'granted' => $granted,
            ], $actor);
        });
    }

    private function lockedParentRecord(User $guardian): ParentRecord
    {
        ParentRecord::query()->firstOrCreate(['user_id' => $guardian->getKey()]);

        return ParentRecord::query()->where('user_id', $guardian->getKey())->lockForUpdate()->firstOrFail();
    }

    /**
     * @throws InvalidValueException when the learner has no enrollment here
     */
    private function refuseALearnerOfAnotherSchool(User $learner): void
    {
        if (!StudentRecord::query()->inSchool()->where('user_id', $learner->getKey())->exists()) {
            throw new InvalidValueException('This learner does not attend this school.');
        }
    }
}
