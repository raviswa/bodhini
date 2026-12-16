<?php

namespace Database\Factories;

use App\Enums\WhatsappHandoffStatus;
use App\Models\Organization;
use App\Models\School;
use App\Models\WhatsappHandoffRequest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WhatsappHandoffRequest>
 */
class WhatsappHandoffRequestFactory extends Factory
{
    protected $model = WhatsappHandoffRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $organization = Organization::factory()->create();
        $school = School::factory()->create(['organization_id' => $organization->id]);

        return [
            'school_id' => $school->id,
            'organization_id' => $organization->id,
            'guardian_phone' => '+9199'.fake()->numerify('########'),
            'student_record_id' => null,
            'reason' => 'ask_for_person',
            'autom8_session_id' => (string) Str::ulid(),
            'external_event_id' => (string) Str::ulid(),
            'status' => WhatsappHandoffStatus::Open,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (): array => [
            'status' => WhatsappHandoffStatus::Closed,
            'staff_reply' => 'Thanks, we will call you.',
            'answered_at' => now(),
        ]);
    }
}
