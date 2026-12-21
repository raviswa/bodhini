<?php

namespace App\Imports;

use App\Actions\Enrollment\ChangeEnrollmentPlacement;
use App\Actions\Enrollment\ChangeEnrollmentStatus;
use App\Actions\Identity\ProvisionAccount;
use App\Contracts\Importer;
use App\Enums\EnrollmentStatus;
use App\Enums\Role;
use App\Exceptions\InvalidValueException;
use App\Models\AcademicCycleSection;
use App\Models\AcademicLevel;
use App\Models\ImportedRecord;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Student\StudentService;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Resolve academic levels and cycle sections by name.
 * Update existing enrollments instead of creating duplicates.
 */
class StudentImporter implements Importer
{
    /**
     * The gender values an account accepts.
     */
    private const array GENDERS = ['Male', 'Female', 'Non-binary', 'Prefer not to say'];

    public function __construct(
        private ProvisionAccount $provisionAccount,
        private ChangeEnrollmentPlacement $changePlacement,
        private ChangeEnrollmentStatus $changeStatus,
        private StudentService $students,
    ) {}

    /**
     * Get the name people choose the import with.
     */
    public function key(): string
    {
        return 'students';
    }

    /**
     * Get the title to show in the interface.
     */
    public function title(): string
    {
        return 'Students';
    }

    /**
     * Get the columns a file must have.
     *
     * @return array<int, string>
     */
    public function requiredColumns(): array
    {
        return ['name', 'email', 'birthday', 'level', 'section'];
    }

    /**
     * Get the columns a file may have.
     *
     * @return array<int, string>
     */
    public function optionalColumns(): array
    {
        return [
            'source_id',
            'gender',
            'admission_number',
            'admission_date',
            'address',
            'city',
            'state',
            'nationality',
            'phone',
        ];
    }

    /**
     * Get one sample row for a downloadable CSV template.
     *
     * @return array<string, string>
     */
    public function exampleRow(): array
    {
        return [
            'name' => 'Anika Sharma',
            'email' => 'anika.sharma@example.test',
            'birthday' => '2022-06-15',
            'level' => 'Pre-K',
            'section' => 'A',
            'source_id' => 'CHILD-001',
            'gender' => 'Female',
            'admission_number' => 'VS-2026-001',
            'admission_date' => '2026-06-01',
            'address' => '7 Venkateshwara Nagar Main Road',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'nationality' => 'Indian',
            'phone' => '9884341413',
        ];
    }

    /**
     * Get the rules one row must follow.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', new_email_rule(), 'max:100'],
            'birthday' => ['required', 'date_format:Y-m-d', 'before:today'],
            'gender' => ['nullable', Rule::in(self::GENDERS)],
            'level' => ['required', 'string', 'max:255'],
            'section' => ['required', 'string', 'max:255', $this->sectionOfTheLevel()],
            'admission_number' => ['nullable', 'string', 'max:255'],
            'admission_date' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Get the rule that the level and the section exist in this cycle.
     *
     * The check finds them the same way the write does, so a row that passes
     * the check does not fail when it is written.
     */
    private function sectionOfTheLevel(): ValidationRule
    {
        return new class implements DataAwareRule, ValidationRule
        {
            /** @var array<string, mixed> */
            private array $row = [];

            /**
             * @param  array<string, mixed>  $data
             */
            public function setData(array $data): static
            {
                $this->row = $data;

                return $this;
            }

            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
                $levelName = (string) ($this->row['level'] ?? '');
                $academicLevel = AcademicLevel::inSchool()->where('name', $levelName)->first();

                if ($academicLevel === null) {
                    $fail("There is no level called {$levelName}.");

                    return;
                }

                $sectionExists = AcademicCycleSection::inSchool()
                    ->where('academic_year_id', current_academic_year_id())
                    ->where('academic_level_id', $academicLevel->id)
                    ->where('name', $value)
                    ->exists();

                if (!$sectionExists) {
                    $fail("The level {$levelName} has no section called {$value} in this cycle.");
                }
            }
        };
    }

    /**
     * Write one checked row.
     *
     * @param  array<string, mixed>  $row
     *
     * @throws InvalidValueException when the level or section is not in this school and cycle
     */
    public function apply(array $row, ?Model $existing): Model
    {
        $academicLevel = AcademicLevel::inSchool()
            ->where('name', $row['level'])
            ->first();

        if ($academicLevel === null) {
            throw new InvalidValueException("There is no level called {$row['level']}.");
        }

        $academicCycleSection = AcademicCycleSection::inSchool()
            ->where('academic_year_id', current_academic_year_id())
            ->where('academic_level_id', $academicLevel->id)
            ->where('name', $row['section'])
            ->first();

        if ($academicCycleSection === null) {
            throw new InvalidValueException("The level {$row['level']} has no section called {$row['section']} in this cycle.");
        }

        if (!$existing instanceof StudentRecord) {
            $existing = $this->enrollmentNamedBySourceId($row);
        }

        $existing = $this->enrollmentForThisRow($row, $existing);

        // A students file and a families file keep separate source-id links.
        // After a delete, or when the same child is uploaded again under the
        // other import, the email is what still finds the earlier enrollment.
        if (!$existing instanceof StudentRecord) {
            $existing = $this->enrollmentThisEmailMayReopen($row);
        }

        $this->refuseALearnerWhoAttendsElsewhere($existing instanceof StudentRecord ? $existing->user?->email : $row['email']);
        $this->refuseAnEmailAnotherAccountHolds($row, $existing);

        $student = $this->accountFor($row, $existing);

        if (!$student->hasRole(Role::Student->value)) {
            $student->assignRole(Role::Student);
        }

        $enrollment = StudentRecord::query()
            ->where('user_id', $student->id)
            ->where('school_id', current_school_id())
            ->first()
            ?? StudentRecord::create([
                'user_id' => $student->id,
                'school_id' => current_school_id(),
                'admission_number' => $this->freeAdmissionNumber($row['admission_number'] ?? null),
                'admission_date' => Carbon::parse($row['admission_date'] ?? school_today()),
            ]);

        // Removing a learner withdraws the enrollment and keeps the row.
        // A later file for the same child has to open that enrollment again.
        if ($enrollment->status->isClosed()) {
            if (!$enrollment->status->canMoveTo(EnrollmentStatus::Active)) {
                throw new InvalidValueException("This learner's earlier enrollment here is {$enrollment->status->label()}, so it cannot be opened again.");
            }

            $this->changeStatus->change(
                enrollment: $enrollment,
                status: EnrollmentStatus::Active,
                actor: auth()->user(),
                reason: 'Imported',
                into: $academicCycleSection,
            );

            return $enrollment->refresh();
        }

        $this->changePlacement->place(
            enrollment: $enrollment,
            academicCycleSection: $academicCycleSection,
            reason: 'Imported',
        );

        return $enrollment->refresh();
    }

    /**
     * Refuse a row for a learner who is enrolled and attending at another school.
     *
     * The admission form refuses the same person. A second enrollment would
     * bypass the campus move and the transfer, which carry the history.
     *
     * @throws InvalidValueException
     */
    private function refuseALearnerWhoAttendsElsewhere(?string $email): void
    {
        $elsewhere = StudentRecord::query()
            ->whereRelation('user', 'email', $email)
            ->where('school_id', '!=', current_school_id())
            ->enrolled()
            ->with('school:id,name,organization_id')
            ->first();

        if ($elsewhere !== null) {
            throw new InvalidValueException($elsewhere->school?->organization_id === current_school()?->organization_id
                ? "This learner attends {$elsewhere->school->name}. Ask that school to move or transfer them."
                : 'This learner is enrolled at another school. Ask that school to move or transfer them.');
        }

        $person = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $email)])->first();

        if ($person?->worksAsStaff() === true) {
            throw new InvalidValueException("{$person->name} works as staff. A member of staff cannot be admitted as a learner.");
        }
    }

    /**
     * Keep a shared twin record from swallowing the other child's email.
     *
     * Two source ids that once named the same email point at one enrollment.
     * A later file that gives them different emails has to open a second
     * learner instead of renaming the first.
     *
     * @param  array<string, mixed>  $row
     */
    private function enrollmentForThisRow(array $row, ?Model $existing): ?Model
    {
        if (!$existing instanceof StudentRecord) {
            return $existing;
        }

        $currentEmail = $existing->user?->email;

        if ($currentEmail === null || strcasecmp((string) $currentEmail, (string) $row['email']) === 0) {
            return $existing;
        }

        if ($this->importedEnrollmentIsShared($existing)) {
            return null;
        }

        return $existing;
    }

    /**
     * Find the enrollment this email may reopen or update.
     *
     * A deleted or withdrawn learner of this school can come back on the same
     * address. A living learner already named by a different source id cannot
     * be swallowed by a second child who was given that same email.
     *
     * @param  array<string, mixed>  $row
     */
    private function enrollmentThisEmailMayReopen(array $row): ?StudentRecord
    {
        $holder = User::withTrashed()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $row['email'])])
            ->first();

        if ($holder === null || $holder->worksAsStaff()) {
            return null;
        }

        $enrollment = StudentRecord::query()
            ->inSchool()
            ->where('user_id', $holder->id)
            ->first();

        if ($enrollment === null) {
            return null;
        }

        $sourceId = $this->sourceIdOf($row);

        // Twins who once shared one enrollment are both linked to it. The
        // child whose email is already on that account comes back. A later
        // source id that was never linked cannot take the same email.
        if ($sourceId !== null
            && $this->enrollmentIsNamedByAnotherSourceId($enrollment, $sourceId)
            && !$this->enrollmentIsNamedBySourceId($enrollment, $sourceId)) {
            return null;
        }

        return $enrollment;
    }

    /**
     * Find the enrollment a students or families source id already wrote.
     *
     * @param  array<string, mixed>  $row
     */
    private function enrollmentNamedBySourceId(array $row): ?StudentRecord
    {
        $sourceId = $this->sourceIdOf($row);

        if ($sourceId === null) {
            return null;
        }

        $enrollment = ImportedRecord::query()
            ->where('school_id', current_school_id())
            ->whereIn('type', ['students', 'onboarding_students', 'families'])
            ->where('source_id', $sourceId)
            ->first()
            ?->subject;

        return $enrollment instanceof StudentRecord ? $enrollment : null;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function sourceIdOf(array $row): ?string
    {
        $sourceId = $row['source_id'] ?? null;

        return is_string($sourceId) && $sourceId !== '' ? $sourceId : null;
    }

    /**
     * Refuse a row whose email already belongs to a different account.
     *
     * @param  array<string, mixed>  $row
     *
     * @throws InvalidValueException
     */
    private function refuseAnEmailAnotherAccountHolds(array $row, ?Model $existing): void
    {
        $holder = User::withTrashed()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $row['email'])])
            ->first();

        if ($holder === null) {
            return;
        }

        if ($existing instanceof StudentRecord && $existing->user_id === $holder->id) {
            return;
        }

        throw new InvalidValueException("Another account already uses {$row['email']}.");
    }

    private function enrollmentIsNamedByAnotherSourceId(StudentRecord $enrollment, string $sourceId): bool
    {
        return ImportedRecord::query()
            ->where('school_id', current_school_id())
            ->whereIn('type', ['students', 'onboarding_students', 'families'])
            ->where('subject_type', $enrollment->getMorphClass())
            ->where('subject_id', $enrollment->id)
            ->where('source_id', '!=', $sourceId)
            ->exists();
    }

    private function enrollmentIsNamedBySourceId(StudentRecord $enrollment, string $sourceId): bool
    {
        return ImportedRecord::query()
            ->where('school_id', current_school_id())
            ->whereIn('type', ['students', 'onboarding_students', 'families'])
            ->where('subject_type', $enrollment->getMorphClass())
            ->where('subject_id', $enrollment->id)
            ->where('source_id', $sourceId)
            ->exists();
    }

    private function importedEnrollmentIsShared(StudentRecord $enrollment): bool
    {
        return ImportedRecord::query()
            ->where('school_id', current_school_id())
            ->whereIn('type', ['students', 'onboarding_students', 'families'])
            ->where('subject_type', $enrollment->getMorphClass())
            ->where('subject_id', $enrollment->id)
            ->count() > 1;
    }

    /**
     * Get the account this row belongs to, making it when it is new.
     *
     * @param  array<string, mixed>  $row
     */
    private function accountFor(array $row, ?Model $existing): User
    {
        if ($existing instanceof StudentRecord) {
            $student = $existing->user;

            if ($student === null) {
                throw new InvalidValueException('This imported learner no longer has an account.');
            }

            if ($student->trashed()) {
                $student->restore();
            }

            $this->useTheEmailFromTheRow($student, (string) $row['email']);
        }

        return $this->provisionAccount->provision([
            'name' => $row['name'],
            'email' => $row['email'],
            'school_id' => current_school_id(),
            'birthday' => $row['birthday'],
            'gender' => $row['gender'] ?? null,
            'address' => $row['address'] ?? 'Not given',
            'nationality' => $row['nationality'] ?? null,
            'state' => $row['state'] ?? null,
            'city' => $row['city'] ?? null,
            'phone' => $row['phone'] ?? null,
        ]);
    }

    /**
     * Keep the imported account on the email the file now names.
     *
     * @throws InvalidValueException when another account already holds that email
     */
    private function useTheEmailFromTheRow(User $student, string $email): void
    {
        if (strcasecmp((string) $student->email, $email) === 0) {
            return;
        }

        $taken = User::withTrashed()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->whereKeyNot($student->id)
            ->exists();

        if ($taken) {
            throw new InvalidValueException("Another account already uses {$email}.");
        }

        $student->forceFill(['email' => $email])->save();
    }

    /**
     * Get the admission number for a new learner.
     *
     * A blank number is made the way the admission form makes it. A number
     * the school already uses is refused in words the reader can act on.
     *
     * @throws InvalidValueException when the school already uses the number
     */
    private function freeAdmissionNumber(?string $admissionNumber): string
    {
        if (blank($admissionNumber)) {
            return $this->students->generateAdmissionNumber(current_school_id());
        }

        if (StudentRecord::inSchool()->where('admission_number', $admissionNumber)->exists()) {
            throw new InvalidValueException("Admission number {$admissionNumber} is already used in this school.");
        }

        return $admissionNumber;
    }
}
