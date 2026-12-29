<?php

namespace App\Livewire\Concerns;

use App\Enums\EmploymentType;
use App\Models\StaffProfile;
use Illuminate\Validation\Rule;

/**
 * The days a member of staff worked from and to.
 */
trait EditsStaffEmploymentDates
{
    public string $employmentType = 'full_time';

    public string $fromDate = '';

    public string $toDate = '';

    protected function fillEmploymentDates(?StaffProfile $profile): void
    {
        $this->employmentType = ($profile?->employment_type ?? EmploymentType::FullTime)->value;
        $this->fromDate = (string) $profile?->joined_on?->toDateString();
        $this->toDate = (string) $profile?->last_working_on?->toDateString();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function employmentDateRules(): array
    {
        return [
            'employmentType' => ['required', Rule::enum(EmploymentType::class)],
            'fromDate' => ['nullable', 'required_with:toDate', 'date_format:Y-m-d'],
            'toDate' => $this->fromDate === ''
                ? ['nullable', 'date_format:Y-m-d']
                : ['nullable', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function employmentDateMessages(): array
    {
        return [
            'fromDate.required_with' => 'Enter the from date when a to date is given.',
            'toDate.after_or_equal' => 'The to date cannot be before the from date.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function employmentDateAttributes(): array
    {
        return ['employmentType' => 'employment type', 'fromDate' => 'from date', 'toDate' => 'to date'];
    }

    /**
     * @return array{employment_type: string, joined_on: string|null, last_working_on: string|null}
     */
    protected function employmentDates(): array
    {
        return [
            'employment_type' => $this->employmentType,
            'joined_on' => $this->fromDate === '' ? null : $this->fromDate,
            'last_working_on' => $this->toDate === '' ? null : $this->toDate,
        ];
    }

    protected function employmentDateErrorField(string $message): string
    {
        return match (true) {
            str_contains($message, 'to date') => 'toDate',
            str_contains($message, 'before they joined') => 'fromDate',
            default => 'designation',
        };
    }
}
