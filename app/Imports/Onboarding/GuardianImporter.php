<?php

namespace App\Imports\Onboarding;

use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\Identity\UpdateGuardianLink;
use App\Contracts\Importer;
use App\Exceptions\InvalidValueException;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Parent\ParentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class GuardianImporter implements Importer
{
    public function __construct(
        private ParentService $parents,
        private ChangeGuardianLink $guardianLinks,
        private UpdateGuardianLink $updateGuardianLink,
    ) {}

    public function key(): string
    {
        return 'onboarding_guardians';
    }

    public function title(): string
    {
        return 'Guardians';
    }

    public function requiredColumns(): array
    {
        return ['parent_name', 'parent_email'];
    }

    public function optionalColumns(): array
    {
        return ['student_email', 'admission_number', 'relationship', 'is_fee_payer', 'source_id'];
    }

    public function exampleRow(): array
    {
        return [
            'parent_name' => 'Ananya Rao',
            'parent_email' => 'ananya.rao@example.test',
            'student_email' => 'learner@example.test',
            'admission_number' => '',
            'relationship' => 'Mother',
            'is_fee_payer' => '1',
            'source_id' => 'PAR-001',
        ];
    }

    public function rules(): array
    {
        return [
            'parent_name' => ['required', 'string', 'max:255'],
            'parent_email' => ['required', 'email', 'max:255'],
            'student_email' => ['nullable', 'email', 'max:255'],
            'admission_number' => ['nullable', 'string', 'max:100'],
            'relationship' => ['nullable', 'string', 'max:100'],
            'is_fee_payer' => ['nullable', Rule::in(['0', '1', 'true', 'false', 'yes', 'no', ''])],
            'source_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function apply(array $row, ?Model $existing): Model
    {
        $parent = $existing instanceof User
            ? $existing
            : User::query()->where('email', $row['parent_email'])->first();

        if ($parent === null) {
            $parent = $this->parents->createParent([
                'name' => $row['parent_name'],
                'email' => $row['parent_email'],
            ]);
        } elseif (!$parent->hasRole('parent')) {
            $parent->assignRole('parent');
            $parent->parentRecord()->firstOrCreate(['user_id' => $parent->id]);
        }

        $learner = $this->resolveLearner($row);

        if ($learner !== null) {
            $this->guardianLinks->link($parent, $learner, auth()->user());

            if (filled($row['relationship'] ?? null) || filled($row['is_fee_payer'] ?? null)) {
                $this->updateGuardianLink->update(
                    $parent,
                    $learner,
                    [
                        'relationship' => filled($row['relationship'] ?? null) ? (string) $row['relationship'] : null,
                        'is_fee_payer' => $this->truthy($row['is_fee_payer'] ?? null),
                    ],
                    auth()->user(),
                );
            }
        }

        return $parent;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function resolveLearner(array $row): ?User
    {
        if (filled($row['student_email'] ?? null)) {
            $user = User::query()->where('email', $row['student_email'])->first();

            if ($user === null) {
                throw new InvalidValueException("No student account with email \"{$row['student_email']}\".");
            }

            return $user;
        }

        if (filled($row['admission_number'] ?? null)) {
            $record = StudentRecord::inSchool()->where('admission_number', $row['admission_number'])->first();

            if ($record === null) {
                throw new InvalidValueException("No student with admission number \"{$row['admission_number']}\".");
            }

            return $record->user;
        }

        return null;
    }

    private function truthy(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'y'], true);
    }
}
