<?php

namespace App\Imports\Onboarding;

use App\Actions\Curriculum\CreateCourseOffering;
use App\Contracts\Importer;
use App\Enums\RosterMode;
use App\Exceptions\InvalidValueException;
use App\Models\AcademicCycleSection;
use App\Models\AcademicLevel;
use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\CourseOffering;
use App\Models\Subject;
use App\Services\Import\SchoolOnboardingContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class OfferingImporter implements Importer
{
    public function __construct(
        private CreateCourseOffering $createCourseOffering,
        private SchoolOnboardingContext $context,
    ) {}

    public function key(): string
    {
        return 'onboarding_offerings';
    }

    public function title(): string
    {
        return 'Offerings';
    }

    public function requiredColumns(): array
    {
        return ['subject', 'level', 'period'];
    }

    public function optionalColumns(): array
    {
        return ['section', 'roster_mode', 'periods_per_week', 'capacity', 'name', 'source_id'];
    }

    public function exampleRow(): array
    {
        return [
            'subject' => 'Mathematics',
            'level' => 'Grade 1',
            'period' => 'all',
            'section' => 'A',
            'roster_mode' => RosterMode::HomeSection->value,
            'periods_per_week' => '5',
            'capacity' => '',
            'name' => '',
            'source_id' => 'OFF-MATH-G1',
        ];
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'level' => ['required', 'string', 'max:255'],
            'period' => ['required', 'string', 'max:100'],
            'section' => ['nullable', 'string', 'max:100'],
            'roster_mode' => ['nullable', Rule::enum(RosterMode::class)],
            'periods_per_week' => ['nullable', 'integer', 'min:1', 'max:80'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'name' => ['nullable', 'string', 'max:100'],
            'source_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function apply(array $row, ?Model $existing): Model
    {
        if ($existing instanceof CourseOffering) {
            return $existing;
        }

        $year = $this->context->academicYear ?? AcademicYear::inSchool()->find(current_academic_year_id());

        if ($year === null) {
            throw new InvalidValueException('Create the academic year before offerings.');
        }

        $subject = Subject::inSchool()->where('name', $row['subject'])->first();
        $level = AcademicLevel::inSchool()->where('name', $row['level'])->first();

        if ($subject === null) {
            throw new InvalidValueException("No subject named \"{$row['subject']}\" exists.");
        }

        if ($level === null) {
            throw new InvalidValueException("No class named \"{$row['level']}\" exists.");
        }

        $rosterMode = filled($row['roster_mode'] ?? null)
            ? RosterMode::from((string) $row['roster_mode'])
            : RosterMode::HomeSection;

        $sectionIds = [];

        if ($rosterMode->usesHomeSections()) {
            if (!filled($row['section'] ?? null)) {
                throw new InvalidValueException('Offerings for a home section need a section name.');
            }

            $section = AcademicCycleSection::inSchool()
                ->where('academic_year_id', $year->id)
                ->where('academic_level_id', $level->id)
                ->where('name', $row['section'])
                ->first();

            if ($section === null) {
                throw new InvalidValueException("No section named \"{$row['section']}\" for {$row['level']}.");
            }

            $sectionIds = [$section->id];
        }

        $planned = filled($row['periods_per_week'] ?? null) ? (int) $row['periods_per_week'] : null;
        $capacity = filled($row['capacity'] ?? null) ? (int) $row['capacity'] : null;
        $name = filled($row['name'] ?? null) ? (string) $row['name'] : null;
        $periodValue = strtolower(trim((string) $row['period']));

        if ($periodValue === 'all') {
            $created = $this->createCourseOffering->createForAcademicYear(
                $subject,
                $year,
                $level,
                $sectionIds,
                $rosterMode,
                [],
                $planned,
                $capacity,
                auth()->user(),
                $name,
            );

            return $created->first() ?? throw new InvalidValueException('No offerings were created for this row.');
        }

        $period = AcademicPeriod::inSchool()
            ->where('academic_year_id', $year->id)
            ->whereNull('parent_id')
            ->where(function ($query) use ($row): void {
                $query->where('name', $row['period'])->orWhere('label', $row['period']);
            })
            ->first();

        if ($period === null) {
            throw new InvalidValueException("No term named \"{$row['period']}\" exists in this year.");
        }

        return $this->createCourseOffering->create(
            $subject,
            $year,
            $period,
            $level,
            $sectionIds,
            $rosterMode,
            [],
            $planned,
            $capacity,
            auth()->user(),
            $name,
        );
    }
}
