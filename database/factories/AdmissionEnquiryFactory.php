<?php

namespace Database\Factories;

use App\Enums\AdmissionEnquirySource;
use App\Enums\AdmissionEnquiryStatus;
use App\Models\AdmissionEnquiry;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdmissionEnquiry>
 */
class AdmissionEnquiryFactory extends Factory
{
    protected $model = AdmissionEnquiry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $school = School::factory()->create();

        return [
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
            'status' => AdmissionEnquiryStatus::Enquiry,
            'source' => AdmissionEnquirySource::WalkIn,
            'contact_name' => fake()->name(),
            'contact_phone' => '+919'.fake()->numerify('#########'),
            'child_name' => fake()->firstName(),
        ];
    }
}
