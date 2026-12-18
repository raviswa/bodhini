<?php

namespace App\Imports\Onboarding;

use App\Actions\Curriculum\ChangeAcademicCycleSectionStatus;
use App\Actions\Curriculum\CreateAcademicCycleSection;
use App\Contracts\Importer;
use App\Enums\AcademicStructureStatus;
use App\Exceptions\InvalidValueException;
use App\Models\AcademicCycleSection;
use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Services\Import\SchoolOnboardingContext;
use Illuminate\Database\Eloquent\Model;

class SectionImporter implements Importer
{
    public function __construct(
        private CreateAcademicCycleSection $createAcademicCycleSection,
        private ChangeAcademicCycleSectionStatus $changeAcademicCycleSectionStatus,
        private SchoolOnboardingContext $context,
    ) {}

    public function key(): string
    {
        return 'onboarding_sections';
    }

    public function title(): string
    {
        return 'Sections';
    }

    public function requiredColumns(): array
    {
        return ['level', 'name'];
    }

    public function optionalColumns(): array
    {
        return ['label', 'capacity', 'source_id'];
    }

    public function exampleRow(): array
    {
        return [
            'level' => 'Grade 1',
            'name' => 'A',
            'label' => 'Grade 1 A',
            'capacity' => '40',
            'source_id' => 'SEC-G1A',
        ];
    }

    public function rules(): array
    {
        return [
            'level' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:100'],
            'label' => ['nullable', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'source_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function apply(array $row, ?Model $existing): Model
    {
        $year = $this->context->academicYear ?? AcademicYear::inSchool()->find(current_academic_year_id());

        if ($year === null) {
            throw new InvalidValueException('Create the academic year (Calendar + Terms) before sections.');
        }

        $level = AcademicLevel::inSchool()->where('name', $row['level'])->first();

        if ($level === null) {
            throw new InvalidValueException("No class named \"{$row['level']}\" exists.");
        }

        if ($existing instanceof AcademicCycleSection) {
            $existing->fill([
                'name' => $row['name'],
                'label' => $row['label'] ?? $existing->label,
                'capacity' => filled($row['capacity'] ?? null) ? (int) $row['capacity'] : $existing->capacity,
            ])->save();

            return $existing;
        }

        $found = AcademicCycleSection::inSchool()
            ->where('academic_year_id', $year->id)
            ->where('academic_level_id', $level->id)
            ->where('name', $row['name'])
            ->first();

        if ($found !== null) {
            return $found;
        }

        $section = $this->createAcademicCycleSection->create(
            $year,
            $level,
            (string) $row['name'],
            [
                'label' => filled($row['label'] ?? null) ? (string) $row['label'] : null,
                'capacity' => filled($row['capacity'] ?? null) ? (int) $row['capacity'] : null,
            ],
            actor: auth()->user(),
        );

        return $this->changeAcademicCycleSectionStatus->change(
            $section,
            AcademicStructureStatus::Active,
            auth()->user(),
        );
    }
}
