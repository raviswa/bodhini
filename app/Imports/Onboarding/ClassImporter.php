<?php

namespace App\Imports\Onboarding;

use App\Actions\Curriculum\CreateAcademicLevel;
use App\Contracts\Importer;
use App\Models\AcademicLevel;
use Illuminate\Database\Eloquent\Model;

class ClassImporter implements Importer
{
    public function __construct(private CreateAcademicLevel $createAcademicLevel) {}

    public function key(): string
    {
        return 'onboarding_classes';
    }

    public function title(): string
    {
        return 'Classes';
    }

    public function requiredColumns(): array
    {
        return ['name'];
    }

    public function optionalColumns(): array
    {
        return ['code', 'position', 'source_id'];
    }

    public function exampleRow(): array
    {
        return [
            'name' => 'Grade 1',
            'code' => 'G1',
            'position' => '1',
            'source_id' => 'CLASS-G1',
        ];
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'source_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function apply(array $row, ?Model $existing): Model
    {
        if ($existing instanceof AcademicLevel) {
            $existing->fill([
                'name' => $row['name'],
                'code' => $row['code'] ?? $existing->code,
                'position' => $row['position'] !== null && $row['position'] !== ''
                    ? (int) $row['position']
                    : $existing->position,
            ])->save();

            return $existing;
        }

        $found = AcademicLevel::inSchool()->where('name', $row['name'])->first();

        if ($found !== null) {
            return $found;
        }

        return $this->createAcademicLevel->create(
            name: (string) $row['name'],
            code: filled($row['code'] ?? null) ? (string) $row['code'] : null,
            position: isset($row['position']) && $row['position'] !== '' ? (int) $row['position'] : 0,
            actor: auth()->user(),
        );
    }
}
