<?php

namespace App\Services\Documents;

use App\Enums\Feature;
use App\Models\OfficialDocumentRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Decide who may look after certificate and letter requests, and which
 * requests of the working school they see.
 */
class OfficialDocumentInbox
{
    public function mayHandleAny(User $actor): bool
    {
        if (current_school_id() === null || $actor->isPortalOnly()) {
            return false;
        }

        return $this->handlesLearners($actor) || $this->handlesStaff($actor);
    }

    public function handlesLearners(User $actor): bool
    {
        return $actor->can('update student');
    }

    public function handlesStaff(User $actor): bool
    {
        return $actor->can('update teacher')
            || (feature_enabled(Feature::StaffOperations) && $actor->can('update staff profile'));
    }

    /**
     * The requests of the working school this person looks after.
     *
     * @return Builder<OfficialDocumentRequest>
     */
    public function inbox(User $actor): Builder
    {
        $query = OfficialDocumentRequest::query()->inSchool();

        if (!$this->mayHandleAny($actor)) {
            return $query->whereRaw('1 = 0');
        }

        $learners = $this->handlesLearners($actor);
        $staff = $this->handlesStaff($actor);

        return match (true) {
            $learners && $staff => $query,
            $learners => $query->whereNotNull('student_record_id'),
            default => $query->whereNull('student_record_id'),
        };
    }
}
