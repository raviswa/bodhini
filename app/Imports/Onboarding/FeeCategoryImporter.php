<?php

namespace App\Imports\Onboarding;

use App\Contracts\Importer;
use App\Models\FeeCategory;
use App\Services\Fee\FeeCategoryService;
use Illuminate\Database\Eloquent\Model;

class FeeCategoryImporter implements Importer
{
    public function __construct(private FeeCategoryService $feeCategories) {}

    public function key(): string
    {
        return 'onboarding_fee_categories';
    }

    public function title(): string
    {
        return 'Fee categories';
    }

    public function requiredColumns(): array
    {
        return ['name'];
    }

    public function optionalColumns(): array
    {
        return ['description', 'source_id'];
    }

    public function exampleRow(): array
    {
        return [
            'name' => 'Tuition',
            'description' => 'Term tuition fees',
            'source_id' => 'FEECAT-TUIT',
        ];
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'source_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function apply(array $row, ?Model $existing): Model
    {
        if ($existing instanceof FeeCategory) {
            return $this->feeCategories->updateFeeCategory($existing, [
                'name' => $row['name'],
                'description' => $row['description'] ?? null,
            ]);
        }

        $found = FeeCategory::inSchool()->where('name', $row['name'])->first();

        if ($found !== null) {
            return $found;
        }

        return $this->feeCategories->storeFeeCategory([
            'name' => $row['name'],
            'description' => $row['description'] ?? null,
            'school_id' => current_school_id(),
        ]);
    }
}
