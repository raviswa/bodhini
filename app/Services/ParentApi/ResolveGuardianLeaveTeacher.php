<?php

namespace App\Services\ParentApi;

use App\Enums\ProgramBatchInstructorRole;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Find the class teacher who should answer a child's absence request.
 */
class ResolveGuardianLeaveTeacher
{
    public function forEnrollment(StudentRecord $enrollment, Carbon|string|null $on = null): ?User
    {
        $day = Carbon::parse($on ?? ($enrollment->school_id !== null ? school_today($enrollment->school_id) : now()));

        $section = $enrollment->sectionOn($day);
        $homeroomId = $section?->homeroom_teacher_id;

        if ($homeroomId !== null) {
            return User::query()->find($homeroomId);
        }

        $participation = ProgramParticipation::query()
            ->where('student_record_id', $enrollment->id)
            ->running()
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->first();

        if ($participation?->staff_id !== null) {
            return User::query()->find($participation->staff_id);
        }

        if ($participation?->program_batch_id === null) {
            return null;
        }

        $participation->loadMissing('batch.instructors');

        $leadId = $participation->batch
            ?->instructors
            ->firstWhere('role', ProgramBatchInstructorRole::Lead)
            ?->user_id;

        if ($leadId === null) {
            $leadId = $participation->batch?->instructors->first()?->user_id;
        }

        return $leadId === null ? null : User::query()->find($leadId);
    }
}
