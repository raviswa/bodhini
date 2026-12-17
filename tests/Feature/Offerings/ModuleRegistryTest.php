<?php

namespace Tests\Feature\Offerings;

use App\Actions\Offerings\SetCampusOfferingOverrides;
use App\Actions\Offerings\SetOrganizationOfferings;
use App\Enums\ModuleStatus;
use App\Enums\Offering;
use App\Models\Organization;
use App\Models\School;
use App\Services\Modules\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_modules_follow_effective_offerings(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $registry = app(ModuleRegistry::class);

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Preschool]);

        $this->assertTrue($registry->enabled('dashboard', $campus));
        $this->assertTrue($registry->enabled('programmes', $campus));
        $this->assertTrue($registry->enabled('classes', $campus));
        $this->assertFalse($registry->enabled('subjects', $campus));
    }

    public function test_tuition_enables_subjects_and_exams_but_not_gradebooks_or_syllabi(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $registry = app(ModuleRegistry::class);

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Tuition]);

        $this->assertTrue($registry->enabled('subjects', $campus));
        $this->assertTrue($registry->enabled('exams', $campus));
        $this->assertFalse($registry->enabled('gradebooks', $campus));
        $this->assertFalse($registry->enabled('syllabi', $campus));
        $this->assertSame(ModuleStatus::Optional, $registry->get('syllabi')->status);
        $this->assertSame(ModuleStatus::Core, $registry->get('exams')->status);
    }

    public function test_preschool_does_not_enable_exams(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $registry = app(ModuleRegistry::class);

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Preschool]);

        $this->assertFalse($registry->enabled('exams', $campus));
        $this->assertFalse($registry->enabled('subjects', $campus));
    }

    public function test_deprecated_hidden_modules_stay_off_unless_support_override(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $registry = app(ModuleRegistry::class);

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Tuition, Offering::Preschool]);

        $this->assertFalse($registry->enabled('groups', $campus));
        $this->assertFalse($registry->enabled('record_sharing', $campus));
        $this->assertFalse($registry->enabled('support_plans', $campus));
        $this->assertFalse($registry->enabled('attendance_legacy_register', $campus));
        $this->assertFalse($registry->enabled('grading_scales', $campus));
        $this->assertTrue($registry->enabled('groups', $campus, supportOverride: true));
    }

    public function test_enrichment_enables_timetables_but_not_classes_or_portal_results(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $registry = app(ModuleRegistry::class);

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Enrichment]);

        $this->assertTrue($registry->enabled('timetables', $campus));
        $this->assertTrue($registry->enabled('programmes', $campus));
        $this->assertFalse($registry->enabled('classes', $campus));
        $this->assertFalse($registry->enabled('sections', $campus));
        $this->assertFalse($registry->enabled('portal_results', $campus));
        $this->assertFalse($registry->enabled('subjects', $campus));
    }

    public function test_campus_override_changes_enabled_modules(): void
    {
        $organization = Organization::factory()->create();
        $preschoolCampus = School::factory()->create(['organization_id' => $organization->id]);
        $academyCampus = School::factory()->create(['organization_id' => $organization->id]);
        $registry = app(ModuleRegistry::class);

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Preschool, Offering::Tuition]);
        app(SetCampusOfferingOverrides::class)->set($preschoolCampus, [Offering::Preschool]);
        app(SetCampusOfferingOverrides::class)->set($academyCampus, [Offering::Tuition]);

        $this->assertTrue($registry->enabled('classes', $preschoolCampus));
        $this->assertFalse($registry->enabled('subjects', $preschoolCampus));
        $this->assertTrue($registry->enabled('subjects', $academyCampus));
        $this->assertTrue($registry->enabled('classes', $academyCampus));
    }

    public function test_campus_moves_require_multiple_campuses(): void
    {
        $organization = Organization::factory()->create();
        $onlyCampus = School::factory()->create(['organization_id' => $organization->id]);
        $registry = app(ModuleRegistry::class);

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Enrichment]);

        $this->assertFalse($registry->enabled('campus_moves', $onlyCampus));

        School::factory()->create(['organization_id' => $organization->id]);

        $this->assertTrue($registry->enabled('campus_moves', $onlyCampus));
    }

    public function test_plan_feature_condition_hook_allows_by_default(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);

        $this->assertTrue(app(ModuleRegistry::class)->planFeatureAllows('anything', $campus));
    }
}
