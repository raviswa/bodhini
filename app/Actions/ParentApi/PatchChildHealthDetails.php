<?php

namespace App\Actions\ParentApi;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Wellbeing\RecordHealthInformation;
use App\Enums\AuditAction;
use App\Exceptions\InvalidValueException;
use App\Models\StudentHealthRecord;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Support\Facades\DB;

/**
 * Limited parent PATCH for the health facts a guardian may keep current.
 */
class PatchChildHealthDetails
{
    /**
     * Fields a guardian may change directly after step-up verification.
     *
     * @var list<string>
     */
    public const WHITELIST = [
        'blood_group',
        'conditions',
        'allergies',
        'medications',
        'dietary_needs',
    ];

    /**
     * Fields that must never be patched by a guardian.
     *
     * @var list<string>
     */
    public const FORBIDDEN = [
        'notes',
        'name',
        'birthday',
    ];

    public function __construct(
        private GuardianChildAccess $access,
        private RecordHealthInformation $recordHealth,
        private RecordAuditEvent $auditor,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws InvalidValueException
     */
    public function patch(User $guardian, StudentRecord $enrollment, array $attributes): StudentHealthRecord
    {
        if (!$this->access->guardianCanViewEnrollment($guardian, $enrollment)) {
            throw new InvalidValueException('This guardian cannot update this child.');
        }

        foreach (array_keys($attributes) as $field) {
            if (in_array($field, self::FORBIDDEN, true)) {
                throw new InvalidValueException('Field "'.$field.'" cannot be changed by a guardian.');
            }

            if (!in_array($field, self::WHITELIST, true)) {
                throw new InvalidValueException('Field "'.$field.'" is not allowed.');
            }
        }

        return DB::transaction(function () use ($guardian, $enrollment, $attributes): StudentHealthRecord {
            $record = $this->recordHealth->record($enrollment, $attributes, $guardian);

            $this->auditor->record(
                action: AuditAction::ParentChildHealthPatched,
                subject: $record,
                context: [
                    'fields' => array_keys($attributes),
                    'guardian_id' => $guardian->id,
                    'enrollment_id' => $enrollment->id,
                ],
                actor: $guardian,
                school: $enrollment->school_id,
            );

            return $record;
        });
    }
}
