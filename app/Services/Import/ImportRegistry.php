<?php

namespace App\Services\Import;

use App\Contracts\Importer;
use App\Exceptions\InvalidValueException;
use App\Imports\FamilyImporter;
use App\Imports\Onboarding\CalendarImporter;
use App\Imports\Onboarding\ClassImporter;
use App\Imports\Onboarding\FeeCategoryImporter;
use App\Imports\Onboarding\FeeImporter;
use App\Imports\Onboarding\GuardianImporter;
use App\Imports\Onboarding\OfferingImporter;
use App\Imports\Onboarding\OnboardingStudentImporter;
use App\Imports\Onboarding\SectionImporter;
use App\Imports\Onboarding\SubjectCatalogueImporter;
use App\Imports\Onboarding\TermImporter;
use App\Imports\ParentImporter;
use App\Imports\StaffImporter;
use App\Imports\StudentImporter;

/**
 * The imports this application can run.
 *
 * A new import is one class and one line here, so checking, previewing, and
 * writing do not change when the list grows.
 */
class ImportRegistry
{
    /**
     * CSV imports shown in the hub and selectable for upload.
     *
     * @var array<int, class-string<Importer>>
     */
    private const PUBLIC_CSV_IMPORTERS = [
        StudentImporter::class,
        StaffImporter::class,
        ParentImporter::class,
        FamilyImporter::class,
    ];

    /**
     * Sheet importers used by the school onboarding workbook.
     *
     * @var array<int, class-string<Importer>>
     */
    private const SHEET_IMPORTERS = [
        CalendarImporter::class,
        TermImporter::class,
        ClassImporter::class,
        SectionImporter::class,
        SubjectCatalogueImporter::class,
        OfferingImporter::class,
        OnboardingStudentImporter::class,
        GuardianImporter::class,
        FeeCategoryImporter::class,
        FeeImporter::class,
    ];

    /**
     * Get the importer with the given name.
     *
     * @throws InvalidValueException when no importer has that name
     */
    public function get(string $key): Importer
    {
        if ($key === SchoolOnboardingSheets::WORKBOOK_TYPE) {
            throw new InvalidValueException('School onboarding uses a workbook, not a single-sheet import.');
        }

        foreach ([...self::PUBLIC_CSV_IMPORTERS, ...self::SHEET_IMPORTERS] as $class) {
            /** @var Importer $importer */
            $importer = app($class);

            if ($importer->key() === $key) {
                return $importer;
            }
        }

        throw new InvalidValueException("There is no import called $key.");
    }

    /**
     * Get every public import choice, by name.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        $importers = [];

        foreach (self::PUBLIC_CSV_IMPORTERS as $class) {
            /** @var Importer $importer */
            $importer = app($class);
            $importers[$importer->key()] = $importer->title();
        }

        $importers[SchoolOnboardingSheets::WORKBOOK_TYPE] = 'School onboarding';

        return $importers;
    }

    /**
     * Get what every public import accepts, for the screen that explains them.
     *
     * @return array<int, array{key: string, title: string, required: array<int, string>, optional: array<int, string>, format?: string, sheets?: array<int, string>}>
     */
    public function describe(): array
    {
        $imports = [];

        foreach (self::PUBLIC_CSV_IMPORTERS as $class) {
            /** @var Importer $importer */
            $importer = app($class);

            $imports[] = [
                'key' => $importer->key(),
                'title' => $importer->title(),
                'required' => $importer->requiredColumns(),
                'optional' => $importer->optionalColumns(),
                'format' => 'csv',
            ];
        }

        $imports[] = [
            'key' => SchoolOnboardingSheets::WORKBOOK_TYPE,
            'title' => 'School onboarding',
            'required' => [],
            'optional' => [],
            'format' => 'xlsx',
            'sheets' => SchoolOnboardingSheets::titles(),
        ];

        return $imports;
    }

    public function isWorkbook(string $type): bool
    {
        return $type === SchoolOnboardingSheets::WORKBOOK_TYPE;
    }
}
