<?php

namespace Database\Factories;

use App\Enums\ParticipationStatus;
use App\Models\Program;
use App\Models\ProgramBatch;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramParticipation>
 */
class ProgramParticipationFactory extends Factory
{
    protected $model = ProgramParticipation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $program = Program::factory()->create();

        return [
            'school_id' => $program->school_id,
            'program_id' => $program->id,
            'program_batch_id' => null,
            'student_record_id' => StudentRecord::factory()->create(['school_id' => $program->school_id])->id,
            'status' => ParticipationStatus::Active,
            'is_primary' => false,
            'starts_on' => now()->toDateString(),
            'ends_on' => null,
            'schedule' => null,
            'note' => null,
            'staff_id' => null,
            'academic_year_id' => null,
        ];
    }

    public function forBatch(ProgramBatch $batch): static
    {
        return $this->state(fn (): array => [
            'school_id' => $batch->school_id,
            'program_id' => $batch->program_id,
            'program_batch_id' => $batch->id,
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => ParticipationStatus::Active]);
    }

    public function requested(): static
    {
        return $this->state(fn (): array => ['status' => ParticipationStatus::Requested]);
    }
}
