<?php

namespace App\Services\ParentApi;

use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Decide which learners a signed-in guardian may read through the parent API.
 */
class GuardianChildAccess
{
    /**
     * @return Collection<int, StudentRecord>
     */
    public function enrollments(User $guardian): Collection
    {
        if ($guardian->parentRecord === null) {
            return new Collection;
        }

        $learnerIds = $guardian->parentRecord->students()->pluck('users.id');

        if ($learnerIds->isEmpty()) {
            return new Collection;
        }

        return StudentRecord::query()
            ->attending()
            ->whereIn('user_id', $learnerIds)
            ->with([
                'school:id,name,organization_id',
                'user:id,name',
            ])
            ->get();
    }

    public function guardianCanViewEnrollment(User $guardian, StudentRecord $enrollment): bool
    {
        if ($guardian->parentRecord === null) {
            return false;
        }

        return $guardian->parentRecord->students()
            ->whereKey($enrollment->user_id)
            ->exists();
    }
}
