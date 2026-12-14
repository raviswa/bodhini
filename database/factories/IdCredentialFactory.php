<?php

namespace Database\Factories;

use App\Enums\IdCredentialStatus;
use App\Enums\IdCredentialSubjectType;
use App\Models\IdCredential;
use App\Models\Organization;
use App\Models\School;
use App\Models\StudentRecord;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<IdCredential>
 */
class IdCredentialFactory extends Factory
{
    protected $model = IdCredential::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $school = School::query()->first() ?? School::factory()->create();
        $organization = $school->organization ?? Organization::factory()->create();
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        return [
            'organization_id' => $organization->id,
            'school_id' => $school->id,
            'subject_type' => IdCredentialSubjectType::StudentRecord,
            'subject_id' => $student->id,
            'token_hash' => hash('sha256', Str::random(43)),
            'status' => IdCredentialStatus::Active,
            'card_number' => strtoupper(Str::random(8)),
            'issued_at' => now(),
            'activated_at' => now(),
        ];
    }

    public function forStaff(int $staffProfileId): static
    {
        return $this->state(fn (): array => [
            'subject_type' => IdCredentialSubjectType::StaffProfile,
            'subject_id' => $staffProfileId,
        ]);
    }
}
