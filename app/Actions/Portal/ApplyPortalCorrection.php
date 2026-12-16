<?php

namespace App\Actions\Portal;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\PortalRequestStatus;
use App\Enums\PortalRequestType;
use App\Exceptions\InvalidValueException;
use App\Models\PortalRequest;
use App\Models\StudentHealthRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Apply an approved correction request's proposed_changes to the learner.
 */
class ApplyPortalCorrection
{
    public function __construct(
        private SubmitPortalRequest $submitPortalRequest,
        private RecordAuditEvent $auditor,
    ) {}

    public function apply(PortalRequest $request, ?User $actor = null, ?string $response = null): PortalRequest
    {
        if ($request->type !== PortalRequestType::Correction) {
            throw new InvalidValueException('Only correction requests can be applied.');
        }

        /** @var array<string, mixed> $proposed */
        $proposed = $request->proposed_changes ?? [];

        if ($proposed === []) {
            throw new InvalidValueException('This correction has no proposed changes to apply.');
        }

        $actor ??= auth()->user();

        return DB::transaction(function () use ($request, $actor, $response, $proposed): PortalRequest {
            $enrollment = $request->studentRecord()->lockForUpdate()->firstOrFail();
            $learner = $enrollment->user()->lockForUpdate()->firstOrFail();

            $userFields = array_intersect_key($proposed, array_flip([
                'name',
                'birthday',
                'gender',
                'address',
                'address_line_2',
                'city',
                'state',
                'postal_code',
                'country',
                'alternate_phone',
                'phone',
                'email',
            ]));

            if ($userFields !== []) {
                $learner->forceFill($userFields)->save();
            }

            $emergencyFields = array_intersect_key($proposed, array_flip([
                'emergency_contact_name',
                'emergency_contact_phone',
                'emergency_contact_relationship',
            ]));

            if ($emergencyFields !== []) {
                $health = StudentHealthRecord::query()->firstOrNew([
                    'student_record_id' => $enrollment->id,
                ]);
                $health->school_id = $enrollment->school_id;
                $health->forceFill($emergencyFields);
                $health->updated_by = $actor?->id;
                $health->save();
            }

            $answered = $this->submitPortalRequest->changeStatus(
                request: $request,
                status: PortalRequestStatus::Answered,
                actor: $actor,
                response: $response ?? 'Correction applied.',
            );

            $this->auditor->record(
                action: AuditAction::PortalCorrectionApplied,
                subject: $answered,
                context: [
                    'fields' => array_keys($proposed),
                    'enrollment_id' => $enrollment->id,
                ],
                actor: $actor,
                school: $answered->school_id,
            );

            return $answered->refresh();
        });
    }
}
