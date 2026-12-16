<?php

namespace App\Actions\ParentApi;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Exceptions\InvalidValueException;
use App\Models\StudentHealthRecord;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Support\Facades\DB;

/**
 * Limited parent PATCH for low-risk contact fields only.
 */
class PatchChildContactDetails
{
    /**
     * Fields a guardian may change directly after step-up verification.
     *
     * @var list<string>
     */
    public const WHITELIST = [
        'address',
        'address_line_2',
        'city',
        'state',
        'postal_code',
        'country',
        'alternate_phone',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relationship',
    ];

    /**
     * Fields that must never be patched by a guardian.
     *
     * @var list<string>
     */
    public const FORBIDDEN = [
        'name',
        'birthday',
        'gender',
        'email',
        'phone',
        'programme',
        'program_id',
        'guardians',
    ];

    public function __construct(
        private GuardianChildAccess $access,
        private RecordAuditEvent $auditor,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function patch(User $guardian, StudentRecord $enrollment, array $attributes): User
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

        $learner = $enrollment->user;
        if ($learner === null) {
            throw new InvalidValueException('Child profile is missing.');
        }

        return DB::transaction(function () use ($guardian, $enrollment, $learner, $attributes): User {
            $userFields = array_intersect_key($attributes, array_flip([
                'address',
                'address_line_2',
                'city',
                'state',
                'postal_code',
                'country',
                'alternate_phone',
            ]));

            if ($userFields !== []) {
                $learner->forceFill($userFields)->save();
            }

            $emergencyFields = array_intersect_key($attributes, array_flip([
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
                $health->updated_by = $guardian->id;
                $health->save();
            }

            $this->auditor->record(
                action: AuditAction::ParentChildDetailsPatched,
                subject: $learner,
                context: [
                    'fields' => array_keys($attributes),
                    'guardian_id' => $guardian->id,
                    'enrollment_id' => $enrollment->id,
                ],
                actor: $guardian,
                school: $enrollment->school_id,
            );

            return $learner->refresh();
        });
    }
}
