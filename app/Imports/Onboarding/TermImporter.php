<?php

namespace App\Imports\Onboarding;

use App\Contracts\Importer;
use App\Enums\AcademicPeriodType;
use App\Exceptions\InvalidValueException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Validate the Terms sheet. Apply is handled with Calendar by the coordinator.
 */
class TermImporter implements Importer
{
    public function key(): string
    {
        return 'onboarding_terms';
    }

    public function title(): string
    {
        return 'Terms';
    }

    public function requiredColumns(): array
    {
        return ['name', 'type', 'starts_on', 'ends_on'];
    }

    public function optionalColumns(): array
    {
        return [];
    }

    public function exampleRow(): array
    {
        return [
            'name' => 'Term 1',
            'type' => AcademicPeriodType::Term->value,
            'starts_on' => '2026-06-01',
            'ends_on' => '2026-09-30',
        ];
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(AcademicPeriodType::class)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ];
    }

    public function apply(array $row, ?Model $existing): Model
    {
        throw new InvalidValueException('Term rows are applied with the Calendar sheet by the onboarding coordinator.');
    }
}
