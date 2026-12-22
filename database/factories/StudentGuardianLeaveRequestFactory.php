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
        $leaveDate = now()->addDay()->toDateString();

        return [
            'school_id' => $school->id,
            'student_record_id' => StudentRecord::factory()->create(['school_id' => $school->id])->id,
            'assigned_teacher_id' => null,
            'guardian_phone' => '+9199'.fake()->numerify('########'),
            'leave_date' => $leaveDate,
            'leave_until' => $leaveDate,
            'note' => 'Fever',
            'status' => StudentGuardianLeaveStatus::Pending,
            'register_applied_through' => null,
            'external_event_id' => (string) Str::ulid(),
        ];
    }
}
