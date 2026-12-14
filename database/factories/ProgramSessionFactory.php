<?php

namespace Database\Factories;

use App\Models\Program;
use App\Models\ProgramSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramSession>
 */
class ProgramSessionFactory extends Factory
{
    protected $model = ProgramSession::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $program = Program::factory()->create();
        $batch = $program->batches()->first()
            ?? \App\Models\ProgramBatch::factory()->forProgram($program)->create();

        return [
            'school_id' => $program->school_id,
            'program_id' => $program->id,
            'program_batch_id' => $batch->id,
            'facility_id' => null,
            'weekday' => null,
            'starts_at' => '08:00:00',
            'ends_at' => '12:00:00',
            'is_active' => true,
        ];
    }
}
