<?php

namespace App\Services\Teacher;

use App\Actions\Staff\ManageStaffProfile;
use App\Enums\EmploymentType;
use App\Enums\Role;
use App\Enums\StaffDesignation;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Print\PrintService;
use App\Services\User\UserService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherService
{
    public function __construct(
        public UserService $user,
        private ManageStaffProfile $staffProfiles,
    ) {}

    /**
     * Get all teachers in school.
     *
     * @return Collection
     */
    public function getAllTeachers()
    {
        return $this->user->getUsersByRole('teacher')->load('teacherRecord');
    }

    /**
     * Add a member of staff and record the job they hold.
     *
     * Teaching designations get the teacher role, so they can be assigned to
     * classes. A caretaker is employed here and does not.
     *
     * @param  array<string, mixed>  $record
     */
    public function createTeacher(array $record): User
    {
        $designation = StaffDesignation::from((string) ($record['designation'] ?? StaffDesignation::Teacher->value));

        $this->user->failIfAlreadyHolds($record['email'], Role::Teacher);

        $learner = StudentRecord::query()
            ->whereRelation('user', 'email', $record['email'])
            ->enrolled()
            ->with('user:id,name')
            ->first();

        if ($learner !== null) {
            throw ValidationException::withMessages([
                'email' => "{$learner->user?->name} is a learner. A learner cannot be made staff.",
            ]);
        }

        return DB::transaction(function () use ($record, $designation): User {
            $teacher = $this->user->createUser($record);
            $this->syncDesignation($teacher, $designation);

            return $teacher;
        });
    }

    /**
     * Update a member of staff, including the job they hold.
     *
     * @param  array<string, mixed>  $records
     */
    public function updateTeacher(User $teacher, array $records): void
    {
        $designation = isset($records['designation'])
            ? StaffDesignation::from((string) $records['designation'])
            : null;
        unset($records['designation']);

        $isTeacher = $teacher->roles()->where('name', Role::Teacher->value)->exists();

        $this->user->updateUser($teacher, $records, $isTeacher ? 'teacher' : null);

        if ($designation !== null) {
            $this->syncDesignation($teacher, $designation);
        }
    }

    /**
     * Give the person this job, and the teacher role only when the job teaches.
     */
    private function syncDesignation(User $person, StaffDesignation $designation): void
    {
        if ($designation->teaches()) {
            if (!$person->hasRole(Role::Teacher)) {
                $person->assignRole(Role::Teacher);
            }
        } elseif ($person->hasRole(Role::Teacher)) {
            $person->removeRole(Role::Teacher);
        }

        $profile = StaffProfile::query()->inSchool()->where('user_id', $person->id)->first();

        if ($profile === null) {
            $this->staffProfiles->create([
                'user_id' => $person->id,
                'job_title' => $designation->label(),
                'employment_type' => EmploymentType::FullTime->value,
                'joined_on' => school_today()->toDateString(),
            ], auth()->user());

            return;
        }

        $this->staffProfiles->update($profile, [
            'staff_number' => $profile->staff_number,
            'job_title' => $designation->label(),
            'department' => $profile->department,
            'employment_type' => $profile->employment_type->value,
            'status' => $profile->status->value,
        ], auth()->user());
    }

    /**
     * Delete teacher.
     *
     *
     * @return void
     */
    public function deleteTeacher(User $teacher)
    {
        $this->user->deleteUser($teacher);
    }

    /**
     * Print a user profile.
     *
     *
     * @return mixed
     */
    public function printProfile(string $name, string $view, array $data)
    {
        return PrintService::page($view, $data);
    }
}
