<?php

namespace Database\Factories;

use App\Enums\StudentGuardianLeaveStatus;
use App\Models\School;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StudentGuardianLeaveRequest>
 */
class StudentGuardianLeaveRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $school = School::factory()->create();

        return [
            'school_id' => $school->id,
            'student_record_id' => StudentRecord::factory()->create(['school_id' => $school->id])->id,
            'guardian_phone' => '+9199'.fake()->numerify('########'),
            'leave_date' => now()->addDay()->toDateString(),
            'note' => 'Fever',
            'status' => StudentGuardianLeaveStatus::Pending,
            'external_event_id' => (string) Str::ulid(),
        ];
    }
}
