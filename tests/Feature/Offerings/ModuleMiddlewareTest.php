<?php

namespace Tests\Feature\Offerings;

use App\Actions\Offerings\SetOrganizationOfferings;
use App\Enums\Offering;
use App\Models\Organization;
use App\Models\School;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleMiddlewareTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_disabled_module_routes_return_404_not_403(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Preschool]);

        $this->authorized_user(['read subject', 'read gradebook', 'menu-gradebook', 'read exam'], $campus);

        $this->get(route('subjects.index'))->assertNotFound();
        $this->get(route('exams.index'))->assertNotFound();
        $this->get(route('cohorts.index'))->assertNotFound();
        $this->get(route('data-sharing-requests.index'))->assertNotFound();
        $this->get(route('attendance.register'))->assertNotFound();
    }

    public function test_tuition_campus_can_open_subjects_but_not_gradebooks(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Tuition]);

        $this->authorized_user(['read subject', 'read gradebook', 'menu-gradebook', 'read exam'], $campus);

        $this->get(route('subjects.index'))->assertOk();
        $this->get(route('exams.index'))->assertNotFound();
        $this->get(route('cohorts.index'))->assertNotFound();
    }
}
