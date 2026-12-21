<?php

namespace App\Imports;

use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\Identity\UpdateGuardianLink;
use App\Contracts\Importer;
use App\Enums\Role;
use App\Exceptions\InvalidValueException;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Parent\ParentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Bring parents in from a file and, when a row names a child, link them.
 *
 * A parent is their own account. The same file can name several children for
 * one parent by repeating the parent email on later rows.
 */
class ParentImporter implements Importer
{
    /**
     * The gender values an account accepts.
     */
    private const array GENDERS = ['Male', 'Female', 'Non-binary', 'Prefer not to say'];

    public function __construct(
        private ParentService $parents,
        private ChangeGuardianLink $guardianLinks,
        private UpdateGuardianLink $updateGuardianLink,
    ) {}

    public function key(): string
    {
        return 'parents';
    }

    public function title(): string
    {
        return 'Parents';
    }

    /**
     * @return array<int, string>
     */
    public function requiredColumns(): array
    {
        return ['name', 'email'];
    }

    /**
     * @return array<int, string>
     */
    public function optionalColumns(): array
    {
        return [
            'source_id',
            'phone',
            'gender',
            'birthday',
            'address',
            'city',
            'state',
            'nationality',
            'student_email',
            'admission_number',
            'relationship',
            'is_fee_payer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function exampleRow(): array
    {
        return [
            'name' => 'Ananya Rao',
            'email' => 'ananya.rao@example.test',
            'source_id' => 'PAR-001',
            'phone' => '9884341413',
            'gender' => 'Female',
            'birthday' => '1990-08-12',
            'address' => '12 Palm Avenue',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'nationality' => 'Indian',
            'student_email' => 'anika.sharma@example.test',
            'admission_number' => 'VS-2026-001',
            'relationship' => 'Mother',
            'is_fee_payer' => '1',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', new_email_rule(), 'max:100'],
            'phone' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(self::GENDERS)],
            'birthday' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'student_email' => ['nullable', 'email', 'max:100'],
            'admission_number' => ['nullable', 'string', 'max:100'],
            'relationship' => ['nullable', 'string', 'max:100'],
            'is_fee_payer' => ['nullable', Rule::in(['0', '1', 'true', 'false', 'yes', 'no', ''])],
            'source_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     *
     * @throws InvalidValueException when the person is a learner, or the named child is not at this school
     */
    public function apply(array $row, ?Model $existing): Model
    {
        $parent = $existing instanceof User
            ? $existing
            : User::withTrashed()->where('email', $row['email'])->first();

        if ($this->isEnrolledLearner($parent, (string) $row['email'])) {
            throw new InvalidValueException('This person is still a learner. A learner cannot be made a parent.');
        }

        if ($parent !== null && $this->isLearnerAccount($parent)) {
            $this->releaseLearnerEmail($parent);
            $parent = null;
        } elseif ($parent?->trashed()) {
            $parent->restore();
        }

        if ($parent === null) {
            $this->freeALearnerPhone($this->blankToNull($row['phone'] ?? null));
            $parent = $this->parents->createParent($this->accountAttributes($row));
        } elseif (!$parent->hasRole(Role::Parent)) {
            $parent->assignRole(Role::Parent);
            $parent->parentRecord()->firstOrCreate(['user_id' => $parent->id]);
        }

        $learner = $this->resolveLearner($row);
        $actor = auth()->user();

        if ($learner !== null) {
            if (!$actor instanceof User) {
                throw new InvalidValueException('A signed-in person has to import parents.');
            }

            $this->guardianLinks->link($parent, $learner, $actor);
            $this->recordLinkDetails($parent, $learner, $row, $actor);
        }

        return $parent;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function accountAttributes(array $row): array
    {
        return [
            'name' => $row['name'],
            'email' => $row['email'],
            'phone' => $this->blankToNull($row['phone'] ?? null),
            'gender' => $this->blankToNull($row['gender'] ?? null),
            'birthday' => $this->blankToNull($row['birthday'] ?? null),
            'address' => $this->blankToNull($row['address'] ?? null),
            'city' => $this->blankToNull($row['city'] ?? null),
            'state' => $this->blankToNull($row['state'] ?? null),
            'nationality' => $this->blankToNull($row['nationality'] ?? null),
        ];
    }

    private function isEnrolledLearner(?User $person, string $email): bool
    {
        $email = $person !== null ? $person->email : $email;

        return StudentRecord::query()
            ->whereRelation('user', 'email', $email)
            ->enrolled()
            ->exists();
    }

    private function isLearnerAccount(User $person): bool
    {
        return StudentRecord::query()->where('user_id', $person->id)->exists();
    }

    /**
     * Let a parent use a phone that was stored on a learner.
     *
     * Early student files put the guardian's number on the child. Phone
     * numbers are unique, so the parent row cannot be written until that
     * number is taken off the child's account.
     */
    private function freeALearnerPhone(?string $phone): void
    {
        if ($phone === null) {
            return;
        }

        $holder = User::withTrashed()->where('phone', $phone)->first();

        if ($holder === null) {
            return;
        }

        if ($this->isLearnerAccount($holder)) {
            $holder->forceFill(['phone' => null])->save();

            return;
        }

        throw new InvalidValueException("Another account already uses the phone {$phone}.");
    }

    /**
     * Free an email a former learner still holds so the parent can use it.
     *
     * Early student files used a parent's address for the child. After that
     * learner is removed, the parent row needs the real address, and the
     * child's history has to stay on the child's account.
     */
    private function releaseLearnerEmail(User $learner): void
    {
        $learner->forceFill([
            'email' => 'released-'.$learner->id.'@learners.invalid',
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $row
     *
     * @throws InvalidValueException when the row names a child this school does not have
     */
    private function resolveLearner(array $row): ?User
    {
        $studentEmail = $this->blankToNull($row['student_email'] ?? null);
        $admissionNumber = $this->blankToNull($row['admission_number'] ?? null);

        if ($studentEmail === null && $admissionNumber === null) {
            return null;
        }

        if ($studentEmail !== null) {
            $user = User::query()->where('email', $studentEmail)->first();

            if ($user === null || !StudentRecord::query()->inSchool()->where('user_id', $user->id)->exists()) {
                throw new InvalidValueException("No student account with email \"{$studentEmail}\".");
            }

            return $user;
        }

        $record = StudentRecord::query()->inSchool()->where('admission_number', $admissionNumber)->first();

        if ($record?->user === null) {
            throw new InvalidValueException("No student with admission number \"{$admissionNumber}\".");
        }

        return $record->user;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function recordLinkDetails(User $parent, User $learner, array $row, User $actor): void
    {
        $attributes = [];

        if ($this->blankToNull($row['relationship'] ?? null) !== null) {
            $attributes['relationship'] = (string) $row['relationship'];
        }

        if ($this->blankToNull($row['is_fee_payer'] ?? null) !== null) {
            $attributes['is_fee_payer'] = $this->truthy($row['is_fee_payer']);
        }

        if ($attributes === []) {
            return;
        }

        $this->updateGuardianLink->update($parent, $learner, $attributes, $actor);
    }

    private function blankToNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function truthy(mixed $value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'y'], true);
    }
}
