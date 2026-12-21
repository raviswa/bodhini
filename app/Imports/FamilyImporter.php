<?php

namespace App\Imports;

use App\Contracts\Importer;
use App\Exceptions\InvalidValueException;
use App\Models\StudentRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Bring a child and their parents in from one row.
 *
 * The student is written first, then each named parent is linked to that
 * child. A later row can name the same parent again for a twin.
 */
class FamilyImporter implements Importer
{
    /**
     * The gender values an account accepts.
     */
    private const array GENDERS = ['Male', 'Female', 'Non-binary', 'Prefer not to say'];

    public function __construct(
        private StudentImporter $students,
        private ParentImporter $parents,
    ) {}

    public function key(): string
    {
        return 'families';
    }

    public function title(): string
    {
        return 'Students and parents';
    }

    /**
     * @return array<int, string>
     */
    public function requiredColumns(): array
    {
        return ['student_name', 'student_email', 'birthday', 'level', 'section'];
    }

    /**
     * @return array<int, string>
     */
    public function optionalColumns(): array
    {
        return [
            'student_source_id',
            'gender',
            'admission_number',
            'admission_date',
            'address',
            'city',
            'state',
            'nationality',
            'mother_name',
            'mother_phone',
            'mother_email',
            'mother_source_id',
            'mother_is_fee_payer',
            'father_name',
            'father_phone',
            'father_email',
            'father_source_id',
            'father_is_fee_payer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function exampleRow(): array
    {
        return [
            'student_name' => 'Anika Sharma',
            'student_email' => 'anika.sharma@example.test',
            'birthday' => '2022-06-15',
            'level' => 'Pre-K',
            'section' => 'A',
            'student_source_id' => 'CHILD-001',
            'gender' => 'Female',
            'admission_number' => 'VS-2026-001',
            'admission_date' => '2026-06-01',
            'address' => '7 Venkateshwara Nagar Main Road',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'nationality' => 'Indian',
            'mother_name' => 'Ananya Rao',
            'mother_phone' => '9884341413',
            'mother_email' => 'ananya.rao@example.test',
            'mother_source_id' => 'PAR-001',
            'mother_is_fee_payer' => '1',
            'father_name' => 'Ravi Rao',
            'father_phone' => '9884341414',
            'father_email' => 'ravi.rao@example.test',
            'father_source_id' => 'PAR-002',
            'father_is_fee_payer' => '0',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_name' => ['required', 'string', 'max:100'],
            'student_email' => ['required', new_email_rule(), 'max:100'],
            'birthday' => ['required', 'date_format:Y-m-d', 'before:today'],
            'gender' => ['nullable', Rule::in(self::GENDERS)],
            'level' => ['required', 'string', 'max:255'],
            'section' => ['required', 'string', 'max:255'],
            'student_source_id' => ['nullable', 'string', 'max:100'],
            'admission_number' => ['nullable', 'string', 'max:255'],
            'admission_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'mother_name' => ['nullable', 'required_with:mother_email', 'string', 'max:100'],
            'mother_phone' => ['nullable', 'string', 'max:100'],
            'mother_email' => ['nullable', 'required_with:mother_name', new_email_rule(), 'max:100'],
            'mother_source_id' => ['nullable', 'string', 'max:100'],
            'mother_is_fee_payer' => ['nullable', Rule::in(['0', '1', 'true', 'false', 'yes', 'no', ''])],
            'father_name' => ['nullable', 'required_with:father_email', 'string', 'max:100'],
            'father_phone' => ['nullable', 'string', 'max:100'],
            'father_email' => ['nullable', 'required_with:father_name', new_email_rule(), 'max:100'],
            'father_source_id' => ['nullable', 'string', 'max:100'],
            'father_is_fee_payer' => ['nullable', Rule::in(['0', '1', 'true', 'false', 'yes', 'no', ''])],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     *
     * @throws InvalidValueException when a parent uses the child's email
     */
    public function apply(array $row, ?Model $existing): Model
    {
        $this->refuseAParentWhoUsesTheChildEmail($row);

        $enrollment = $this->students->apply($this->studentRow($row), $existing);

        if (!$enrollment instanceof StudentRecord) {
            throw new InvalidValueException('The student row did not write an enrollment.');
        }

        $this->linkParent($row, 'mother', 'Mother', $enrollment);
        $this->linkParent($row, 'father', 'Father', $enrollment);

        return $enrollment->refresh();
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function studentRow(array $row): array
    {
        return [
            'name' => $row['student_name'],
            'email' => $row['student_email'],
            'birthday' => $row['birthday'],
            'level' => $row['level'],
            'section' => $row['section'],
            'source_id' => $row['student_source_id'] ?? null,
            'gender' => $row['gender'] ?? null,
            'admission_number' => $row['admission_number'] ?? null,
            'admission_date' => $row['admission_date'] ?? null,
            'address' => $row['address'] ?? null,
            'city' => $row['city'] ?? null,
            'state' => $row['state'] ?? null,
            'nationality' => $row['nationality'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function linkParent(array $row, string $prefix, string $relationship, StudentRecord $enrollment): void
    {
        $email = $this->blankToNull($row[$prefix.'_email'] ?? null);
        $name = $this->blankToNull($row[$prefix.'_name'] ?? null);

        if ($email === null || $name === null) {
            return;
        }

        $this->parents->apply([
            'name' => $name,
            'email' => $email,
            'phone' => $row[$prefix.'_phone'] ?? null,
            'source_id' => $row[$prefix.'_source_id'] ?? null,
            'address' => $row['address'] ?? null,
            'city' => $row['city'] ?? null,
            'state' => $row['state'] ?? null,
            'nationality' => $row['nationality'] ?? null,
            'student_email' => $enrollment->user?->email,
            'relationship' => $relationship,
            'is_fee_payer' => $row[$prefix.'_is_fee_payer'] ?? null,
        ], null);
    }

    /**
     * @param  array<string, mixed>  $row
     *
     * @throws InvalidValueException
     */
    private function refuseAParentWhoUsesTheChildEmail(array $row): void
    {
        $studentEmail = mb_strtolower(trim((string) $row['student_email']));

        foreach (['mother_email', 'father_email'] as $column) {
            $parentEmail = $this->blankToNull($row[$column] ?? null);

            if ($parentEmail !== null && mb_strtolower($parentEmail) === $studentEmail) {
                throw new InvalidValueException('A parent cannot use the child\'s email. Give the child their own address.');
            }
        }
    }

    private function blankToNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
