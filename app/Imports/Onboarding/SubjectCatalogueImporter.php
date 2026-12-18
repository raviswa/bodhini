<?php

namespace App\Imports\Onboarding;

use App\Contracts\Importer;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Model;

class SubjectCatalogueImporter implements Importer
{
    public function key(): string
    {
        return 'onboarding_subjects';
    }

    public function title(): string
    {
        return 'Subjects';
    }

    public function requiredColumns(): array
    {
        return ['name'];
    }

    public function optionalColumns(): array
    {
        return ['short_name', 'source_id'];
    }

    public function exampleRow(): array
    {
        return [
            'name' => 'Mathematics',
            'short_name' => 'Maths',
            'source_id' => 'SUB-MATH',
        ];
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['nullable', 'string', 'max:50'],
            'source_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function apply(array $row, ?Model $existing): Model
    {
        if ($existing instanceof Subject) {
            $existing->fill([
                'name' => $row['name'],
                'short_name' => filled($row['short_name'] ?? null) ? (string) $row['short_name'] : $existing->short_name,
            ])->save();

            return $existing;
        }

        $shortName = filled($row['short_name'] ?? null)
            ? (string) $row['short_name']
            : str((string) $row['name'])->substr(0, 10)->toString();

        return Subject::firstOrCreate(
            ['school_id' => current_school_id(), 'name' => $row['name']],
            ['short_name' => $shortName],
        );
    }
}
