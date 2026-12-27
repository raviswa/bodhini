<?php

namespace App\Services\PublicSchool;

use App\Models\ParentRecord;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\ParentApi\ParentApiPhone;

/**
 * Decide whether a public form visitor is an enrolled family or an outsider.
 */
class PublicSchoolAudience
{
    public function __construct(private ParentApiPhone $phones) {}

    /**
     * @return 'parent'|'outsider'
     */
    public function forPhone(School $school, string $phone): string
    {
        $guardian = User::query()->whereIn('phone', $this->phones->variants($phone))->first();
        $parentRecord = $guardian?->parentRecord;

        if ($guardian === null || !$parentRecord instanceof ParentRecord) {
            return 'outsider';
        }

        $learnerIds = $parentRecord->students()->pluck('users.id');

        $enrolled = StudentRecord::query()
            ->attending()
            ->where('school_id', $school->id)
            ->whereIn('user_id', $learnerIds)
            ->exists();

        return $enrolled ? 'parent' : 'outsider';
    }

    public function sessionKey(School $school): string
    {
        return 'public_school.'.$school->public_id;
    }
}
