<?php

namespace App\Livewire;

use App\Actions\Academic\SaveAcademicCalendar;
use App\Enums\AcademicPeriodStatus;
use App\Enums\AcademicPeriodType;
use App\Exceptions\InvalidValueException;
use App\Models\AcademicYear;
use App\Models\TimetableTimeSlot;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

class AcademicCalendarForm extends Component
{
    public ?AcademicYear $academicYear = null;

    public bool $setupWizard = false;

    public string $startsOn = '';

    public string $endsOn = '';

    public string $structure = 'three_terms';

    /** @var array<int, array{id?: int|null, name: string, type: string, starts_on: string, ends_on: string}> */
    public array $periods = [];

    /** @var array<int, array{id: int, timetable: string, period: string, date: string}> */
    public array $dateImpactWarnings = [];

    public bool $showDateImpactWarning = false;

    public bool $dateImpactAcknowledged = false;

    public function mount(?AcademicYear $academicYear = null, bool $setupWizard = false): void
    {
        $this->academicYear = $academicYear;
        $this->setupWizard = $setupWizard;

        if ($academicYear !== null) {
            $this->startsOn = $academicYear->starts_on?->toDateString() ?? '';
            $this->endsOn = $academicYear->ends_on?->toDateString() ?? '';
            $this->periods = $academicYear->topLevelPeriods()->get()->map(fn ($period): array => [
                'id' => $period->id,
                'name' => $period->displayName,
                'type' => $period->type->value,
                'starts_on' => $period->starts_on?->toDateString() ?? '',
                'ends_on' => $period->ends_on?->toDateString() ?? '',
            ])->all();
            $this->structure = 'custom';

            return;
        }

        [$this->startsOn, $this->endsOn] = $this->defaultAcademicYearDates();

        // Creating again while a draft already covers these days should open
        // that draft, not fight it with an overlap error on save.
        $draft = $this->overlappingDraft(
            Carbon::parse($this->startsOn),
            Carbon::parse($this->endsOn),
        );

        if ($draft !== null) {
            $this->academicYear = $draft;
            $this->startsOn = $draft->starts_on?->toDateString() ?? $this->startsOn;
            $this->endsOn = $draft->ends_on?->toDateString() ?? $this->endsOn;
            $this->periods = $draft->topLevelPeriods()->reorder()->orderBy('position')->orderBy('id')->get()
                ->map(fn ($period): array => [
                    'id' => $period->id,
                    'name' => $period->displayName,
                    'type' => $period->type->value,
                    'starts_on' => $period->starts_on?->toDateString() ?? '',
                    'ends_on' => $period->ends_on?->toDateString() ?? '',
                ])->all();
            $this->structure = $this->periods === [] ? 'three_terms' : 'custom';

            if ($this->periods === []) {
                $this->generatePeriods();
            }

            return;
        }

        $this->generatePeriods();
    }

    private function overlappingDraft(Carbon $startsOn, Carbon $endsOn): ?AcademicYear
    {
        $school = school_context()->school();

        if ($school === null) {
            return null;
        }

        return $school->academicYears()
            ->where('status', AcademicPeriodStatus::Draft)
            ->whereNotNull('starts_on')
            ->whereNotNull('ends_on')
            ->whereDate('starts_on', '<=', $endsOn->toDateString())
            ->whereDate('ends_on', '>=', $startsOn->toDateString())
            ->orderBy('starts_on')
            ->first();
    }

    /**
     * The school year that contains today, running 1 June to 31 March.
     *
     * April and May sit after one year has ended and before the next has
     * started, so a new calendar opens on the coming 1 June.
     *
     * @return array{0: string, 1: string}
     */
    private function defaultAcademicYearDates(): array
    {
        $today = now()->startOfDay();
        $startYear = $today->month >= 6 ? $today->year : $today->year - 1;

        if ($today->month === 4 || $today->month === 5) {
            $startYear = $today->year;
        }

        return [
            Carbon::create($startYear, 6, 1)->toDateString(),
            Carbon::create($startYear + 1, 3, 31)->toDateString(),
        ];
    }

    public function updatedStructure(): void
    {
        $this->generatePeriods();
    }

    public function generatePeriods(): void
    {
        $this->validateOnly('startsOn', $this->dateRules());
        $this->validateOnly('endsOn', $this->dateRules());

        $count = match ($this->structure) {
            'two_semesters' => 2,
            'three_trimesters', 'three_terms' => 3,
            'four_quarters' => 4,
            default => 1,
        };
        $type = match ($this->structure) {
            'two_semesters' => AcademicPeriodType::Semester,
            'three_trimesters' => AcademicPeriodType::Trimester,
            'four_quarters' => AcademicPeriodType::Quarter,
            'custom' => AcademicPeriodType::Other,
            default => AcademicPeriodType::Term,
        };

        $firstDay = Carbon::parse($this->startsOn)->startOfDay();
        $lastDay = Carbon::parse($this->endsOn)->startOfDay();
        $bounds = $this->juneToMarchTerms($firstDay, $lastDay, $count, $type) ?? [];
        $this->periods = [];

        if ($bounds === []) {
            $intervalDays = $firstDay->diff($lastDay)->days;
            $totalDays = ($intervalDays === false ? 0 : $intervalDays) + 1;
            $baseLength = intdiv($totalDays, $count);
            $remainder = $totalDays % $count;
            $cursor = $firstDay->copy();

            for ($position = 1; $position <= $count; $position++) {
                $length = $baseLength + ($position <= $remainder ? 1 : 0);
                $periodEndsOn = $cursor->copy()->addDays($length - 1);
                $bounds[] = [$cursor->copy(), $periodEndsOn];
                $cursor = $periodEndsOn->copy()->addDay();
            }
        }

        foreach ($bounds as $position => $bound) {
            $labelNumber = $position + 1;
            $label = $type === AcademicPeriodType::Other ? 'Period '.$labelNumber : $type->label().' '.$labelNumber;

            $this->periods[] = [
                'name' => $label,
                'type' => $type->value,
                'starts_on' => $bound[0]->toDateString(),
                'ends_on' => $bound[1]->toDateString(),
            ];
        }
    }

    /**
     * Three terms for a 1 June to 31 March school year: June, October, and January.
     *
     * @return list<array{0: Carbon, 1: Carbon}>|null
     */
    private function juneToMarchTerms(Carbon $firstDay, Carbon $lastDay, int $count, AcademicPeriodType $type): ?array
    {
        $isJuneToMarch = $count === 3
            && $type === AcademicPeriodType::Term
            && $firstDay->month === 6
            && $firstDay->day === 1
            && $lastDay->month === 3
            && $lastDay->day === 31
            && $lastDay->year === $firstDay->year + 1;

        if (!$isJuneToMarch) {
            return null;
        }

        return [
            [$firstDay->copy(), Carbon::create($firstDay->year, 9, 30)->startOfDay()],
            [Carbon::create($firstDay->year, 10, 1)->startOfDay(), Carbon::create($firstDay->year, 12, 31)->startOfDay()],
            [Carbon::create($lastDay->year, 1, 1)->startOfDay(), $lastDay->copy()],
        ];
    }

    public function addPeriod(): void
    {
        $this->periods[] = [
            'name' => 'Period '.(count($this->periods) + 1),
            'type' => AcademicPeriodType::Other->value,
            'starts_on' => $this->startsOn,
            'ends_on' => $this->endsOn,
        ];
        $this->structure = 'custom';
    }

    public function removePeriod(int $index): void
    {
        if (count($this->periods) === 1) {
            return;
        }

        unset($this->periods[$index]);
        $this->periods = array_values($this->periods);
        $this->structure = 'custom';
    }

    public function save(SaveAcademicCalendar $saveAcademicCalendar): void
    {
        $this->authorizeCalendarChange();
        $validated = $this->validate();

        $this->dateImpactWarnings = $this->findTimetableDateImpacts($validated['periods']);

        if ($this->dateImpactWarnings !== [] && !$this->dateImpactAcknowledged) {
            $this->showDateImpactWarning = true;

            return;
        }

        $this->showDateImpactWarning = false;

        try {
            $calendar = $saveAcademicCalendar->save(
                school_context()->schoolOrFail(),
                Carbon::parse($validated['startsOn']),
                Carbon::parse($validated['endsOn']),
                $validated['periods'],
                auth()->user(),
                $this->academicYear,
            );
        } catch (InvalidValueException $exception) {
            $this->addError('startsOn', $exception->getMessage());

            return;
        }

        if ($this->setupWizard) {
            $this->redirectRoute('academic-years.setup', [$calendar, 'teaching']);

            return;
        }

        $this->redirectRoute('academic-years.show', $calendar);
    }

    public function saveWithDateImpact(SaveAcademicCalendar $saveAcademicCalendar): void
    {
        $this->dateImpactAcknowledged = true;
        $this->save($saveAcademicCalendar);
    }

    public function reviewDateChanges(): void
    {
        $this->dateImpactAcknowledged = false;
        $this->showDateImpactWarning = false;
    }

    public function updatedPeriods(): void
    {
        $this->dateImpactAcknowledged = false;
        $this->showDateImpactWarning = false;
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'startsOn' => ['required', 'date'],
            'endsOn' => ['required', 'date', 'after_or_equal:startsOn'],
            'structure' => ['required', Rule::in(array_keys($this->structures()))],
            'periods' => ['required', 'array', 'min:1', 'max:8'],
            'periods.*.id' => ['nullable', 'integer'],
            'periods.*.name' => ['required', 'string', 'max:100'],
            'periods.*.type' => ['required', Rule::in(array_map(fn (AcademicPeriodType $type): string => $type->value, $this->periodTypes()))],
            'periods.*.starts_on' => ['required', 'date'],
            'periods.*.ends_on' => ['required', 'date', 'after_or_equal:periods.*.starts_on'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    private function dateRules(): array
    {
        return [
            'startsOn' => ['required', 'date'],
            'endsOn' => ['required', 'date', 'after_or_equal:startsOn'],
        ];
    }

    /** @return array<string, string> */
    public function structures(): array
    {
        return [
            'three_terms' => 'Three terms',
            'two_semesters' => 'Two semesters',
            'three_trimesters' => 'Three trimesters',
            'four_quarters' => 'Four quarters',
            'custom' => 'Custom',
        ];
    }

    /** @return array<int, AcademicPeriodType> */
    public function periodTypes(): array
    {
        return [
            AcademicPeriodType::Term,
            AcademicPeriodType::Semester,
            AcademicPeriodType::Trimester,
            AcademicPeriodType::Quarter,
            AcademicPeriodType::Other,
        ];
    }

    public function canEdit(): bool
    {
        return $this->academicYear === null || $this->academicYear->status === AcademicPeriodStatus::Draft;
    }

    private function authorizeCalendarChange(): void
    {
        $ability = $this->academicYear === null ? 'create' : 'update';
        abort_unless(auth()->user()?->can($ability, $this->academicYear ?? AcademicYear::class), 403);
        abort_unless($this->canEdit(), 422, 'Only draft school calendars can be edited here.');
    }

    /**
     * Find one-date slots that a draft calendar edit would leave outside
     * their period.
     *
     * @param  array<int, array{id?: int|null, name: string, type: string, starts_on: string, ends_on: string}>  $periods
     * @return array<int, array{id: int, timetable: string, period: string, date: string}>
     */
    private function findTimetableDateImpacts(array $periods): array
    {
        if ($this->academicYear === null) {
            return [];
        }

        $periodDates = collect($periods)
            ->filter(fn (array $period): bool => isset($period['id']))
            ->mapWithKeys(fn (array $period): array => [
                (int) $period['id'] => [
                    'name' => $period['name'],
                    'starts_on' => Carbon::parse($period['starts_on']),
                    'ends_on' => Carbon::parse($period['ends_on']),
                ],
            ]);

        if ($periodDates->isEmpty()) {
            return [];
        }

        return TimetableTimeSlot::query()
            ->whereHas('timetable', fn ($query) => $query->whereIn('academic_period_id', $periodDates->keys()->all()))
            ->where('recurrence', 'one_time')
            ->whereNotNull('occurs_on')
            ->with('timetable:id,name,academic_period_id')
            ->get(['id', 'timetable_id', 'occurs_on'])
            ->filter(function (TimetableTimeSlot $slot) use ($periodDates): bool {
                $period = $periodDates->get($slot->timetable->academic_period_id);

                return $period !== null
                    && ($slot->occurs_on->lt($period['starts_on'])
                        || $slot->occurs_on->gt($period['ends_on']));
            })
            ->map(fn (TimetableTimeSlot $slot): array => [
                'id' => $slot->id,
                'timetable' => $slot->timetable->name,
                'period' => $periodDates->get($slot->timetable->academic_period_id)['name'],
                'date' => $slot->occurs_on->toFormattedDateString(),
            ])
            ->values()
            ->all();
    }

    public function render(): View
    {
        return view('livewire.academic-calendar-form');
    }
}
