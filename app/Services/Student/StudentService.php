<?php

namespace App\Services\Student;

use App\Actions\Cohort\ChangeProgramParticipation;
use App\Actions\Enrollment\ChangeEnrollmentPlacement;
use App\Actions\Enrollment\ChangeEnrollmentStatus;
use App\Enums\AcademicStructureStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\Role;
use App\Exceptions\EmptyRecordsException;
use App\Exceptions\InvalidValueException;
use App\Models\AcademicCycleSection;
use App\Models\Program;
use App\Models\ProgramBatch;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Print\PrintService;
use App\Services\User\UserService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentService
{
    /**
     * Instance of user service.
     *
     * @var UserService
     */
    public $userService;

    /**
     * Instance of the enrollment state action.
     */
    public ChangeEnrollmentStatus $changeEnrollmentStatusAction;

    /**
     * Instance of the enrollment placement action.
     */
    public ChangeEnrollmentPlacement $changeEnrollmentPlacementAction;

    public function __construct(
        UserService $userService,
        ChangeEnrollmentStatus $changeEnrollmentStatusAction,
        ChangeEnrollmentPlacement $changeEnrollmentPlacementAction,
        private ChangeProgramParticipation $changeProgramParticipation,
    ) {
        $this->userService = $userService;
        $this->changeEnrollmentStatusAction = $changeEnrollmentStatusAction;
        $this->changeEnrollmentPlacementAction = $changeEnrollmentPlacementAction;
    }

    /**
     * Get all students in school.
     *
     * @return Collection<int, User>
     */
    public function getAllStudents()
    {
        return $this->userService->getUsersByRole('student')->load('studentRecord');
    }

    /**
     * Get all active students in school.
     *
     * @return Collection<int, User>
     */
    public function getAllActiveStudents()
    {
        return $this->userService->getUsersByRole('student')->load('studentRecord')->filter(function (User $student) {
            return $student->studentRecord?->status === EnrollmentStatus::Active;
        });
    }

    /**
     * Get all graduated students in school.
     *
     * @return Collection<int, User>
     */
    public function getAllGraduatedStudents()
    {
        return $this->userService->getUsersByRole('student')->load('studentRecord')->filter(function (User $student) {
            return $student->studentRecord?->isGraduated() === true;
        });
    }

    /**
     * Get a student by id.
     *
     * @param  array<int, int>|int  $id  student id
     * @return User|Collection<int, User>|null
     */
    public function getStudentById($id)
    {
        return $this->userService->getUserById($id)->load('studentRecord');
    }

    /**
     * Create student.
     */
    public function createStudent(array $record): User
    {
        $this->userService->failIfAlreadyHolds($record['email'], Role::Student);

        $person = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($record['email'])])->first();

        if ($person?->worksAsStaff() === true) {
            throw ValidationException::withMessages([
                'email' => "{$person->name} works as staff. A member of staff cannot be admitted as a learner.",
            ]);
        }

        $enrolledElsewhere = StudentRecord::query()
            ->whereRelation('user', 'email', $record['email'])
            ->where('school_id', '!=', current_school_id())
            ->enrolled()
            ->exists();

        if ($enrolledElsewhere) {
            throw ValidationException::withMessages([
                'email' => 'This learner is enrolled at another school. Ask that school to move or transfer them.',
            ]);
        }

        return DB::transaction(function () use ($record): User {
            $student = $this->userService->createUser($record);
            $student->assignRole(Role::Student);

            $this->createStudentRecord($student, $record);

            return $student;
        });
    }

    /**
     * Create record for student.
     *
     * Section placement stays when the sections module is on. Enrichment-only
     * campuses skip section and require an active programme batch place instead.
     *
     * @param  array<string, mixed>  $record
     *
     * @throws InvalidValueException
     */
    public function createStudentRecord(User $student, array $record): void
    {
        $record['admission_number'] ??= $this->generateAdmissionNumber();
        $school = current_school();
        $sectionsEnabled = $school !== null && modules()->enabled('sections', $school);

        $enrollment = StudentRecord::firstOrCreate([
            'user_id' => $student->id,
            'school_id' => current_school_id(),
        ], [
            'admission_number' => $record['admission_number'],
            'admission_date' => $record['admission_date'],
            'academic_cycle_section_id' => null,
        ]);

        if ($sectionsEnabled) {
            if (current_academic_year_id() == null) {
                throw new EmptyRecordsException('Academic Year not set');
            }

            $academicCycleSection = AcademicCycleSection::inSchool()
                ->whereKey($record['academic_cycle_section_id'])
                ->where('academic_year_id', current_academic_year_id())
                ->where('status', AcademicStructureStatus::Active)
                ->firstOrFail();

            $this->changeEnrollmentPlacementAction->place(
                enrollment: $enrollment,
                academicCycleSection: $academicCycleSection,
                actor: auth()->user(),
                reason: 'Admission',
            );

            return;
        }

        $program = Program::inSchool()
            ->active()
            ->whereKey($record['program_id'] ?? null)
            ->firstOrFail();

        $batch = ProgramBatch::inSchool()
            ->active()
            ->where('program_id', $program->id)
            ->whereKey($record['program_batch_id'] ?? null)
            ->firstOrFail();

        $this->changeProgramParticipation->join(
            program: $program,
            enrollment: $enrollment,
            startsOn: $record['admission_date'] ?? school_today(),
            actor: auth()->user(),
            batch: $batch,
            activate: true,
        );
    }

    /**
     * Update student.
     *
     *
     * @return void
     */
    public function updateStudent(User $student, $records)
    {
        $student = $this->userService->updateUser($student, $records);
    }

    /**
     * Delete student.
     *
     * The learner leaves this school first. An enrollment left active would
     * keep their seat, their place on registers, and the bills of a learner
     * nobody can open any more.
     */
    public function deleteStudent(User $student): void
    {
        DB::transaction(function () use ($student): void {
            $enrollment = StudentRecord::query()
                ->inSchool()
                ->where('user_id', $student->id)
                ->enrolled()
                ->first();

            if ($enrollment !== null) {
                $this->changeEnrollmentStatusAction->change(
                    enrollment: $enrollment,
                    status: EnrollmentStatus::Withdrawn,
                    actor: auth()->user(),
                    reason: 'Removed from the school',
                );
            }

            $this->userService->deleteUser($student);
        });
    }

    /**
     * Generate admission number.
     *
     * @return string
     */
    public function generateAdmissionNumber($schoolId = null)
    {
        $schoolInitials = (School::find($schoolId) ?? current_school())->initials;
        $schoolInitials != null && $schoolInitials .= '/';
        $currentYear = date('y');
        do {
            $admissionNumber = "$schoolInitials"."$currentYear/".\mt_rand('100000', '999999');
            if (StudentRecord::where('admission_number', $admissionNumber)->count() <= 0) {
                $uniqueAdmissionNumberFound = true;
            } else {
                $uniqueAdmissionNumberFound = false;
            }
        } while ($uniqueAdmissionNumberFound == false);

        return $admissionNumber;
    }

    /**
     * Print student profile.
     *
     *
     * @return Response
     */
    public function printProfile(string $name, string $view, array $data)
    {
        return PrintService::page($view, $data);
    }
}
