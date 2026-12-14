<?php

namespace Database\Factories;

use App\Models\Program;
use App\Models\ProgramBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramBatch>
 */
class ProgramBatchFactory extends Factory
{
    protected $model = ProgramBatch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $program = Program::factory()->create();

        return [
            'school_id' => $program->school_id,
            'program_id' => $program->id,
            'name' => fake()->unique()->words(2, true),
            'capacity' => null,
            'is_active' => true,
            'starts_on' => null,
            'ends_on' => null,
        ];
    }

    public function forProgram(Program $program): static
    {
        return $this->state(fn (): array => [
            'school_id' => $program->school_id,
            'program_id' => $program->id,
        ]);
    }

    public function withCapacity(int $capacity): static
    {
        return $this->state(fn (): array => ['capacity' => $capacity]);
    }
}
