<?php

namespace App\Imports\Onboarding;

use App\Contracts\Importer;
use App\Exceptions\InvalidValueException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Validate the Calendar sheet (year dates). Apply is handled by the coordinator with Terms.
 */
class CalendarImporter implements Importer
{
    public function key(): string
    {
        return 'onboarding_calendar';
    }

    public function title(): string
    {
        return 'Calendar';
    }

    public function requiredColumns(): array
    {
        return ['starts_on', 'ends_on'];
    }

    public function optionalColumns(): array
    {
        return [];
    }

    public function exampleRow(): array
    {
        return [
            'starts_on' => '2026-06-01',
            'ends_on' => '2027-03-31',
        ];
    }

    public function rules(): array
    {
        return [
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ];
    }

    public function apply(array $row, ?Model $existing): Model
    {
        throw new InvalidValueException('Calendar rows are applied with the Terms sheet by the onboarding coordinator.');
    }

    public function parseDates(array $row): array
    {
        return [
            Carbon::parse((string) $row['starts_on'])->startOfDay(),
            Carbon::parse((string) $row['ends_on'])->startOfDay(),
        ];
    }
}
