<?php

namespace App\Imports\Onboarding;

use App\Imports\StudentImporter;
use Illuminate\Validation\Rule;

/**
 * Student rows for the onboarding workbook.
 *
 * Level and section names are checked when the sheet is written, after Classes
 * and Sections have been applied. Staging only checks shape and formats.
 */
class OnboardingStudentImporter extends StudentImporter
{
    public function key(): string
    {
        return 'onboarding_students';
    }

    public function title(): string
    {
        return 'Students';
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', new_email_rule(), 'max:100'],
            'birthday' => ['required', 'date_format:Y-m-d', 'before:today'],
            'gender' => ['nullable', Rule::in(['Male', 'Female', 'Non-binary', 'Prefer not to say'])],
            'level' => ['required', 'string', 'max:255'],
            'section' => ['required', 'string', 'max:255'],
            'admission_number' => ['nullable', 'string', 'max:255'],
            'admission_date' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:100'],
            'source_id' => ['nullable', 'string', 'max:100'],
        ];
    }
}
