<?php

namespace Database\Factories;

use App\Enums\IdCardOrientation;
use App\Enums\IdCardPattern;
use App\Models\IdCardTemplate;
use App\Models\Organization;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IdCardTemplate>
 */
class IdCardTemplateFactory extends Factory
{
    protected $model = IdCardTemplate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $school = School::query()->first() ?? School::factory()->create();

        return [
            'organization_id' => $school->organization_id ?? Organization::factory(),
            'school_id' => $school->id,
            'design_key' => 'landscape-coral',
            'orientation' => IdCardOrientation::Landscape,
            'name' => 'Default card',
            'is_default' => true,
            'colours' => null,
            'pattern' => IdCardPattern::Corners,
            'show_logo' => true,
            'remove_logo_background' => false,
            'show_blood_group' => true,
            'show_admission_number' => true,
            'show_role_or_programme' => true,
            'show_guardian_details' => true,
            'show_academic_year' => true,
            'back_phone' => $school->phone,
            'back_text' => 'If found, please return to the campus office.',
        ];
    }
}
