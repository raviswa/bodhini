<?php

namespace App\Livewire;

use App\Actions\Curriculum\CreateCourseOffering as CreateCourseOfferingAction;
use App\Actions\Curriculum\CreateCourseOfferingsForSections;
use App\Enums\AcademicStructureStatus;
use App\Enums\RosterMode;
use App\Exceptions\InvalidValueException;
use App\Models\AcademicCycleSection;
use App\Models\AcademicLevel;
use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\CourseOffering;
use App\Models\StudentRecord;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Add one or more subjects to a school year for a class, a group, or named learners.
 *
 * Shared year, class, term, and roster sit above a grid of subject rows so staff
 * can plan several offerings in one save.
 */
class CreateCourseOffering extends Component
{
    public ?int $academicYearId = null;

    public ?int $academicLevelId = null;

    public string $rosterMode = '';

    /** @var array<int, int|string> */
    public array $academicCycleSectionIds = [];

    /** @var array<int, int|string> */
    public array $studentRecordIds = [];

    public string $academicPeriodId = '';

    /**
     * Subject rows to create with the shared year, class, term, and roster.
     *
     * @var array<int, array{subject_id: int|string|null, name: string, planned_periods_per_week: int|string|null, capacity: int|string|null}>
     */
    public array $rows = [];

    public bool $setup = false;

    public function mount(?int $academicYearId = null, bool $setup = false): void
    {
        Gate::authorize('create', CourseOffering::class);

        $this->setup = $setup;
        $academicYear = AcademicYear::inSchool()->find($academicYearId ?: current_academic_year_id());
        $this->academicYearId = $academicYear?->id;
        $this->rosterMode = ($academicYear === null ? RosterMode::HomeSection : instructional_model($academicYear)->defaultRosterMode())->value;
        $this->rows = [$this->emptyRow()];
    }

    public function updatedAcademicYearId(): void
    {
        $this->reset('academicCycleSectionIds', 'studentRecordIds', 'academicPeriodId');
        $this->keepRosterModeAllowed();
    }

    public function updatedAcademicLevelId(): void
    {
        $this->reset('academicCycleSectionIds', 'studentRecordIds');
        $this->keepRosterModeAllowed();
    }

    public function addRow(): void
    {
        $this->rows[] = $this->emptyRow();
    }

    public function removeRow(int $index): void
    {
        if (count($this->rows) <= 1) {
            return;
        }

        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    public function save(
        CreateCourseOfferingAction $createCourseOffering,
        CreateCourseOfferingsForSections $createCourseOfferingsForSections,
    ): void {
        Gate::authorize('create', CourseOffering::class);

        $this->validate([
            'academicYearId' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', current_school_id())],
            'academicLevelId' => ['required', 'integer', Rule::exists('academic_levels', 'id')->where('school_id', current_school_id())],
            'rosterMode' => ['required', Rule::enum(RosterMode::class)],
            'academicCycleSectionIds' => ['array', Rule::requiredIf(in_array($this->rosterMode, [RosterMode::HomeSection->value, RosterMode::CombinedHomeSections->value], true))],
            'academicCycleSectionIds.*' => ['integer', 'distinct', Rule::exists('academic_cycle_sections', 'id')->where('school_id', current_school_id())],
            'studentRecordIds' => ['array', Rule::requiredIf($this->rosterMode === RosterMode::IndividualRoster->value)],
            'studentRecordIds.*' => ['integer', 'distinct', Rule::exists('student_records', 'id')->where('school_id', current_school_id())],
            'academicPeriodId' => ['required', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value !== 'all' && !AcademicPeriod::inSchool()->whereKey((int) $value)->where('academic_year_id', $this->academicYearId)->exists()) {
                    $fail('Choose a period of this year.');
                }
            }],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', current_school_id())],
            'rows.*.name' => ['nullable', 'string', 'max:100'],
            'rows.*.planned_periods_per_week' => ['nullable', 'integer', 'min:1', 'max:80'],
            'rows.*.capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
        ], [
            'academicCycleSectionIds.required' => 'Choose at least one '.strtolower(school_term('section', 'section')).'.',
            'studentRecordIds.required' => 'Choose at least one learner.',
        ]);

        foreach ($this->rows as $index => $row) {
            $hasDetails = filled($row['name'] ?? null)
                || filled($row['planned_periods_per_week'] ?? null)
                || filled($row['capacity'] ?? null);

            if ($hasDetails && blank($row['subject_id'] ?? null)) {
                $this->addError("rows.{$index}.subject_id", 'Choose a '.strtolower(school_term('course', 'subject')).'.');
            }
        }

        $filledRows = array_values(array_filter(
            $this->rows,
            fn (array $row): bool => filled($row['subject_id'] ?? null),
        ));

        if ($filledRows === []) {
            $this->addError('rows.0.subject_id', 'Choose at least one '.strtolower(school_term('course', 'subject')).'.');
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $academicYear = AcademicYear::inSchool()->findOrFail($this->academicYearId);
        $academicLevel = AcademicLevel::inSchool()->findOrFail($this->academicLevelId);
        $rosterMode = RosterMode::from($this->rosterMode);
        $sectionIds = $rosterMode->usesHomeSections() ? array_map('intval', $this->academicCycleSectionIds) : [];
        $learnerIds = $rosterMode === RosterMode::IndividualRoster ? array_map('intval', $this->studentRecordIds) : [];

        $created = 0;

        try {
            foreach ($filledRows as $row) {
                $subject = Subject::inSchool()->findOrFail((int) $row['subject_id']);
                $plannedPeriodsPerWeek = $this->wholeNumber($row['planned_periods_per_week'] ?? null);
                $capacity = $this->wholeNumber($row['capacity'] ?? null);
                $name = filled($row['name'] ?? null) ? trim((string) $row['name']) : null;

                if ($rosterMode === RosterMode::HomeSection && count($sectionIds) > 1) {
                    $created += $createCourseOfferingsForSections->create(
                        $subject,
                        $academicYear,
                        $this->academicPeriodId,
                        $academicLevel,
                        $sectionIds,
                        $plannedPeriodsPerWeek,
                        $capacity,
                        auth()->user(),
                    )->count();
                } elseif ($this->academicPeriodId === 'all') {
                    $created += $createCourseOffering->createForAcademicYear(
                        $subject,
                        $academicYear,
                        $academicLevel,
                        $sectionIds,
                        $rosterMode,
                        $learnerIds,
                        $plannedPeriodsPerWeek,
                        $capacity,
                        auth()->user(),
                        $name,
                    )->count();
                } else {
                    $createCourseOffering->create(
                        $subject,
                        $academicYear,
                        AcademicPeriod::inSchool()->findOrFail((int) $this->academicPeriodId),
                        $academicLevel,
                        $sectionIds,
                        $rosterMode,
                        $learnerIds,
                        $plannedPeriodsPerWeek,
                        $capacity,
                        auth()->user(),
                        $name,
                    );
                    $created++;
                }
            }
        } catch (InvalidValueException $exception) {
            $message = $exception->getMessage();
            $field = str_contains(strtolower($message), 'period') || str_contains(strtolower($message), 'cycle')
                ? 'academicPeriodId'
                : 'rows.0.subject_id';
            $this->addError($field, $message);

            return;
        }

        session()->flash('success', $created === 1
            ? '1 '.strtolower(school_term('course', 'subject')).' added for review.'
            : "{$created} ".strtolower(school_terms('course', 'subjects')).' added for review.');

        $this->setup
            ? $this->redirectRoute('academic-years.setup', [$academicYear, 'subjects'])
            : $this->redirectRoute('course-offerings.index');
    }

    public function render(): View
    {
        $academicYears = AcademicYear::inSchool()->with('topLevelPeriods')->orderByDesc('start_year')->get();
        $selectedYear = $academicYears->firstWhere('id', $this->academicYearId);
        $selectedLevel = $this->selectedLevel();

        return view('livewire.create-course-offering', [
            'academicYears' => $academicYears,
            'selectedYear' => $selectedYear,
            'academicLevels' => AcademicLevel::inSchool()->orderBy('position')->orderBy('name')->get(),
            'selectedLevel' => $selectedLevel,
            'rosterModes' => $this->allowedRosterModes($selectedYear, $selectedLevel),
            'sections' => $this->sections($selectedLevel),
            'learners' => $this->rosterMode === RosterMode::IndividualRoster->value ? $this->learners($selectedLevel) : collect(),
            'subjects' => Subject::inSchool()->orderBy('name')->get(),
        ]);
    }

    /**
     * @return array{subject_id: null, name: string, planned_periods_per_week: null, capacity: null}
     */
    private function emptyRow(): array
    {
        return [
            'subject_id' => null,
            'name' => '',
            'planned_periods_per_week' => null,
            'capacity' => null,
        ];
    }

    private function wholeNumber(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function selectedLevel(): ?AcademicLevel
    {
        return $this->academicLevelId === null ? null : AcademicLevel::inSchool()->find($this->academicLevelId);
    }

    /**
     * Get the rosters the year's teaching setup and the chosen level allow.
     *
     * @return array<int, RosterMode>
     */
    private function allowedRosterModes(?AcademicYear $academicYear, ?AcademicLevel $academicLevel): array
    {
        $rosterModes = $academicYear instanceof AcademicYear ? instructional_model($academicYear)->rosterModes() : RosterMode::cases();

        if ($academicLevel === null) {
            return $rosterModes;
        }

        return array_values(array_filter($rosterModes, fn (RosterMode $mode): bool => $academicLevel->allowsRosterMode($mode)));
    }

    /**
     * Keep the chosen roster when it still fits, or fall back to the first that does.
     */
    private function keepRosterModeAllowed(): void
    {
        $allowed = array_map(
            fn (RosterMode $mode): string => $mode->value,
            $this->allowedRosterModes(AcademicYear::inSchool()->find($this->academicYearId), $this->selectedLevel()),
        );

        if (!in_array($this->rosterMode, $allowed, true)) {
            $this->rosterMode = $allowed[0] ?? RosterMode::HomeSection->value;
        }
    }

    /**
     * @return Collection<int, AcademicCycleSection>
     */
    private function sections(?AcademicLevel $academicLevel): Collection
    {
        if ($academicLevel === null || $this->academicYearId === null) {
            return new Collection;
        }

        return AcademicCycleSection::inSchool()
            ->where('academic_year_id', $this->academicYearId)
            ->where('academic_level_id', $academicLevel->id)
            ->where('status', '!=', AcademicStructureStatus::Archived)
            ->orderBy('position')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, StudentRecord>
     */
    private function learners(?AcademicLevel $academicLevel): Collection
    {
        if ($academicLevel === null || $this->academicYearId === null) {
            return new Collection;
        }

        return StudentRecord::inSchool()
            ->attending()
            ->with(['academicCycleSection:id,name,label,academic_level_id', 'academicCycleSection.academicLevel:id,name', 'user:id,name'])
            ->whereHas('academicCycleSection', fn (Builder $query) => $query
                ->where('academic_year_id', $this->academicYearId)
                ->whereIn('academic_level_id', $academicLevel->teachingScopeIds()))
            ->orderBy('admission_number')
            ->get();
    }
}
