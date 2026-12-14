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
        $program = Program::query()->first();

        return [
            'school_id' => $program?->school_id ?? 1,
            'program_id' => $program?->id ?? 1,
            'weekday' => null,
            'starts_at' => '08:00:00',
            'ends_at' => '12:00:00',
            'is_active' => true,
        ];
    }
}
