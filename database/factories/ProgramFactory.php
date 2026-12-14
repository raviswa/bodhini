<?php

namespace Database\Factories;

use App\Enums\ProgramType;
use App\Models\Program;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    protected $model = Program::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::first()?->id ?? School::factory(),
            'name' => fake()->unique()->words(2, true),
            'type' => ProgramType::Enrichment,
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }

    public function preschool(): static
    {
        return $this->state(fn (): array => ['type' => ProgramType::Preschool]);
    }

    public function daycare(): static
    {
        return $this->state(fn (): array => ['type' => ProgramType::Daycare]);
    }

    public function enrichment(): static
    {
        return $this->state(fn (): array => ['type' => ProgramType::Enrichment]);
    }

    public function tuition(): static
    {
        return $this->state(fn (): array => ['type' => ProgramType::Tuition]);
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Program $program): void {
            if ($program->batches()->exists()) {
                return;
            }

            \App\Models\ProgramBatch::query()->create([
                'school_id' => $program->school_id,
                'program_id' => $program->id,
                'name' => 'Default',
                'capacity' => null,
                'is_active' => true,
            ]);
        });
    }
}
