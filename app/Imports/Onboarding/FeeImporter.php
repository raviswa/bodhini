<?php

namespace App\Imports\Onboarding;

use App\Contracts\Importer;
use App\Exceptions\InvalidValueException;
use App\Models\Fee;
use App\Models\FeeCategory;
use App\Services\Fee\FeeService;
use Illuminate\Database\Eloquent\Model;

class FeeImporter implements Importer
{
    public function __construct(private FeeService $fees) {}

    public function key(): string
    {
        return 'onboarding_fees';
    }

    public function title(): string
    {
        return 'Fees';
    }

    public function requiredColumns(): array
    {
        return ['name', 'category'];
    }

    public function optionalColumns(): array
    {
        return ['description', 'source_id'];
    }

    public function exampleRow(): array
    {
        return [
            'name' => 'Term 1 Tuition',
            'category' => 'Tuition',
            'description' => 'Tuition for the first term',
            'source_id' => 'FEE-T1',
        ];
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'source_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function apply(array $row, ?Model $existing): Model
    {
        $category = FeeCategory::inSchool()->where('name', $row['category'])->first();

        if ($category === null) {
            throw new InvalidValueException("No fee category named \"{$row['category']}\" exists.");
        }

        if ($existing instanceof Fee) {
            return $this->fees->updateFee($existing, [
                'name' => $row['name'],
                'description' => $row['description'] ?? null,
            ]);
        }

        $found = Fee::query()
            ->where('fee_category_id', $category->id)
            ->where('name', $row['name'])
            ->first();

        if ($found !== null) {
            return $found;
        }

        return $this->fees->storeFee([
            'name' => $row['name'],
            'description' => $row['description'] ?? null,
            'fee_category_id' => $category->id,
        ]);
    }
}
