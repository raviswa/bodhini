<?php

namespace App\Services\Import;

/**
 * Ordered sheets in the school onboarding workbook and their importer keys.
 */
class SchoolOnboardingSheets
{
    public const WORKBOOK_TYPE = 'school_onboarding';

    public const INSTRUCTIONS = '_Instructions';

    /**
     * Sheet title => importer key, in apply order.
     *
     * @var array<string, string>
     */
    public const SHEETS = [
        'Calendar' => 'onboarding_calendar',
        'Terms' => 'onboarding_terms',
        'Classes' => 'onboarding_classes',
        'Sections' => 'onboarding_sections',
        'Subjects' => 'onboarding_subjects',
        'Offerings' => 'onboarding_offerings',
        'Staff' => 'staff',
        'Students' => 'onboarding_students',
        'Guardians' => 'onboarding_guardians',
        'FeeCategories' => 'onboarding_fee_categories',
        'Fees' => 'onboarding_fees',
    ];

    /**
     * @return list<string>
     */
    public static function titles(): array
    {
        return array_keys(self::SHEETS);
    }

    public static function importerKey(string $sheetTitle): ?string
    {
        return self::SHEETS[$sheetTitle] ?? null;
    }

    public static function isKnownSheet(string $sheetTitle): bool
    {
        return $sheetTitle === self::INSTRUCTIONS || isset(self::SHEETS[$sheetTitle]);
    }
}
