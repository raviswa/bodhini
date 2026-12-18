<?php

namespace App\Services\Import;

use App\Actions\Academic\PublishAcademicCalendar;
use App\Actions\Academic\SaveAcademicCalendar;
use App\Enums\ImportRowState;
use App\Enums\ImportStatus;
use App\Exceptions\InvalidValueException;
use App\Imports\Onboarding\CalendarImporter;
use App\Models\AcademicCycleSection;
use App\Models\AcademicLevel;
use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\School;
use App\Models\User;
use App\Services\AcademicYear\AcademicYearService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Stage and apply a multi-sheet school onboarding workbook.
 */
class SchoolOnboardingCoordinator
{
    public function __construct(
        private SchoolOnboardingWorkbook $workbook,
        private ImportRunner $runner,
        private SchoolOnboardingContext $context,
        private SaveAcademicCalendar $saveAcademicCalendar,
        private PublishAcademicCalendar $publishAcademicCalendar,
        private AcademicYearService $academicYears,
        private CalendarImporter $calendarImporter,
    ) {}

    /**
     * @throws InvalidValueException
     */
    public function stage(string $path, ?string $sourceName = null, ?User $actor = null): ImportBatch
    {
        $sheets = $this->workbook->read($path);

        return DB::transaction(function () use ($sheets, $sourceName, $actor): ImportBatch {
            $parent = ImportBatch::create([
                'school_id' => current_school_id(),
                'type' => SchoolOnboardingSheets::WORKBOOK_TYPE,
                'source_name' => $sourceName,
                'created_by' => $actor?->id ?? auth()->id(),
                'status' => ImportStatus::Draft->value,
            ]);

            $totalRows = 0;
            $totalValid = 0;
            $totalInvalid = 0;

            foreach (SchoolOnboardingSheets::SHEETS as $title => $importerKey) {
                $rows = $sheets[$title] ?? [];

                if ($rows === []) {
                    continue;
                }

                try {
                    $child = $this->runner->stage(
                        type: $importerKey,
                        rows: $rows,
                        sourceName: $title,
                        actor: $actor,
                        parent: $parent,
                    );
                } catch (InvalidValueException $exception) {
                    throw new InvalidValueException("Sheet \"{$title}\": ".$exception->getMessage(), previous: $exception);
                }

                $this->prefixRowErrorsWithSheet($child, $title);

                $totalRows += $child->row_count;
                $totalValid += $child->valid_count;
                $totalInvalid += $child->invalid_count;
            }

            if ($totalRows === 0) {
                throw new InvalidValueException('The workbook has no data rows to import.');
            }

            $this->refuseIncompleteCalendar($parent);
            $this->validateStudentPlacementsAgainstSheets($parent, $sheets);

            $parent->refresh();
            $totalValid = (int) $parent->children()->sum('valid_count');
            $totalInvalid = (int) $parent->children()->sum('invalid_count');

            $parent->forceFill([
                'status' => ImportStatus::Checked,
                'row_count' => $totalRows,
                'valid_count' => $totalValid,
                'invalid_count' => $totalInvalid,
            ])->save();

            return $parent;
        });
    }

    /**
     * @throws InvalidValueException
     */
    public function apply(ImportBatch $batch): ImportBatch
    {
        if ($batch->type !== SchoolOnboardingSheets::WORKBOOK_TYPE) {
            throw new InvalidValueException('This import is not a school onboarding workbook.');
        }

        if ($batch->parent_batch_id !== null) {
            throw new InvalidValueException('Apply the parent onboarding import, not a sheet.');
        }

        if ($batch->invalid_count > 0) {
            throw new InvalidValueException('Fix every sheet error before writing this onboarding workbook.');
        }

        $this->runner->claimForApply($batch);

        $this->context->forget();
        $actor = auth()->user();
        $applied = 0;

        try {
            $applied += $this->applyCalendarAndTerms($batch, $actor);

            foreach (SchoolOnboardingSheets::SHEETS as $title => $importerKey) {
                if (in_array($importerKey, ['onboarding_calendar', 'onboarding_terms'], true)) {
                    continue;
                }

                $child = $batch->children()->where('type', $importerKey)->first();

                if ($child === null) {
                    continue;
                }

                $child = $this->runner->apply($child);
                $applied += $child->applied_count;
            }
        } catch (Throwable $exception) {
            $batch->forceFill([
                'status' => ImportStatus::Failed,
                'applied_count' => $applied,
            ])->save();

            $this->context->forget();

            throw $exception instanceof InvalidValueException
                ? $exception
                : new InvalidValueException('Onboarding could not finish. Some sheets may already be written.', previous: $exception);
        }

        $batch->forceFill([
            'status' => ImportStatus::Applied,
            'applied_count' => $applied,
            'applied_at' => now(),
        ])->save();

        $this->context->forget();

        return $batch->refresh();
    }

    /**
     * @throws InvalidValueException
     */
    public function cancel(ImportBatch $batch): ImportBatch
    {
        foreach ($batch->children as $child) {
            if ($child->status->canBeApplied()) {
                $this->runner->cancel($child);
            }
        }

        return $this->runner->cancel($batch);
    }

    /**
     * @throws InvalidValueException
     */
    private function refuseIncompleteCalendar(ImportBatch $parent): void
    {
        $calendar = $parent->children()->where('type', 'onboarding_calendar')->first();
        $terms = $parent->children()->where('type', 'onboarding_terms')->first();

        if ($calendar === null && $terms === null) {
            return;
        }

        if ($calendar === null) {
            throw new InvalidValueException('The Terms sheet needs a Calendar sheet with the year dates.');
        }

        if ($terms === null) {
            throw new InvalidValueException('The Calendar sheet needs a Terms sheet with at least one period.');
        }

        if ($calendar->row_count !== 1) {
            throw new InvalidValueException('The Calendar sheet must have exactly one data row.');
        }
    }

    /**
     * @throws InvalidValueException
     */
    private function applyCalendarAndTerms(ImportBatch $parent, ?User $actor): int
    {
        $calendarBatch = $parent->children()->where('type', 'onboarding_calendar')->first();
        $termsBatch = $parent->children()->where('type', 'onboarding_terms')->first();

        if ($calendarBatch === null && $termsBatch === null) {
            $this->context->academicYear = current_academic_year();

            return 0;
        }

        if ($calendarBatch === null || $termsBatch === null) {
            throw new InvalidValueException('Calendar and Terms must both be present to create the school year.');
        }

        $this->runner->claimForApply($calendarBatch);
        $this->runner->claimForApply($termsBatch);

        $calendarRow = $calendarBatch->rows()->ready()->first();
        $termRows = $termsBatch->rows()->ready()->get();

        if ($calendarRow === null || $termRows->isEmpty()) {
            throw new InvalidValueException('Calendar and Terms need at least one ready row each.');
        }

        [$startsOn, $endsOn] = $this->calendarImporter->parseDates($calendarRow->payload);

        $periods = $termRows->map(fn (ImportRow $row): array => [
            'name' => (string) $row->payload['name'],
            'type' => (string) $row->payload['type'],
            'starts_on' => Carbon::parse((string) $row->payload['starts_on'])->toDateString(),
            'ends_on' => Carbon::parse((string) $row->payload['ends_on'])->toDateString(),
        ])->all();

        $school = School::query()->findOrFail(current_school_id());

        $year = $this->saveAcademicCalendar->save(
            $school,
            $startsOn,
            $endsOn,
            $periods,
            $actor,
        );

        $year = $this->publishAcademicCalendar->publish($year, $actor);
        $this->academicYears->setSchoolDefaultAcademicYear($year);

        if ($actor instanceof User) {
            $this->academicYears->setAcademicYear($year->id, $actor);
        }

        $this->context->academicYear = $year;

        $this->markBatchRowsApplied($calendarBatch, $year);
        $this->markBatchRowsApplied($termsBatch, $year);

        return $calendarBatch->applied_count + $termsBatch->applied_count;
    }

    private function markBatchRowsApplied(ImportBatch $batch, mixed $subject): void
    {
        $applied = 0;

        foreach ($batch->rows()->ready()->get() as $row) {
            $row->forceFill([
                'state' => ImportRowState::Applied,
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => $subject->getKey(),
            ])->save();
            $applied++;
        }

        $invalid = $batch->rows()->broken()->count();

        $batch->forceFill([
            'status' => ImportStatus::Applied,
            'applied_count' => $applied,
            'valid_count' => $batch->row_count - $invalid,
            'invalid_count' => $invalid,
            'applied_at' => now(),
        ])->save();
    }

    private function prefixRowErrorsWithSheet(ImportBatch $child, string $sheetTitle): void
    {
        foreach ($child->rows()->broken()->get() as $row) {
            $errors = collect($row->errors ?? [])
                ->map(fn (string $error): string => "[{$sheetTitle}] {$error}")
                ->all();

            $row->forceFill(['errors' => $errors])->save();
        }
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $sheets
     */
    private function validateStudentPlacementsAgainstSheets(ImportBatch $parent, array $sheets): void
    {
        $students = $parent->children()->where('type', 'onboarding_students')->first();

        if ($students === null) {
            return;
        }

        $classNames = collect($sheets['Classes'] ?? [])
            ->pluck('name')
            ->filter()
            ->map(fn (mixed $name): string => (string) $name)
            ->merge(
                AcademicLevel::inSchool()->pluck('name')
            )
            ->unique()
            ->all();

        $sectionKeys = collect($sheets['Sections'] ?? [])
            ->map(fn (array $row): string => strtolower((string) ($row['level'] ?? '').'|'.(string) ($row['name'] ?? '')))
            ->filter(fn (string $key): bool => $key !== '|')
            ->merge(
                AcademicCycleSection::inSchool()
                    ->with('academicLevel:id,name')
                    ->get()
                    ->map(fn ($section): string => strtolower($section->academicLevel?->name.'|'.$section->name))
            )
            ->unique()
            ->all();

        foreach ($students->rows()->ready()->get() as $row) {
            $errors = [];
            $level = (string) ($row->payload['level'] ?? '');
            $section = (string) ($row->payload['section'] ?? '');

            if ($level !== '' && !in_array($level, $classNames, true)) {
                $errors[] = "[Students] There is no level called {$level}.";
            }

            $key = strtolower($level.'|'.$section);

            if ($level !== '' && $section !== '' && !in_array($key, $sectionKeys, true)) {
                $errors[] = "[Students] The level {$level} has no section called {$section} in this cycle.";
            }

            if ($errors === []) {
                continue;
            }

            $row->forceFill([
                'state' => ImportRowState::Invalid,
                'errors' => $errors,
            ])->save();
        }

        $invalid = $students->rows()->broken()->count();
        $students->forceFill([
            'valid_count' => $students->row_count - $invalid,
            'invalid_count' => $invalid,
        ])->save();
    }
}
