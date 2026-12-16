<?php

namespace Tests\Feature\Offerings;

use App\Actions\Offerings\SetOrganizationOfferings;
use App\Enums\Offering;
use App\Models\Organization;
use App\Models\School;
use App\Services\Authorization\RoleAuthority;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorityModuleFilterTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_roles_screen_hides_permissions_for_disabled_modules(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        app(SetOrganizationOfferings::class)->set($organization, [Offering::Preschool]);

        $this->platform_admin($campus);
        $grantable = app(RoleAuthority::class)->grantableBy(auth()->user(), $campus);

        $this->assertFalse($grantable->contains('read subject'));
        $this->assertFalse($grantable->contains('read gradebook'));
        $this->assertFalse($grantable->contains('read exam'));
        $this->assertFalse($grantable->contains('read cohort'));
        $this->assertFalse($grantable->contains('take attendance'));
        $this->assertTrue($grantable->contains('read program'));
        $this->assertTrue($grantable->contains('read student'));
    }

    public function test_tuition_offerings_expose_subject_permissions_not_gradebooks(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        app(SetOrganizationOfferings::class)->set($organization, [Offering::Tuition]);

        $this->platform_admin($campus);
        $grantable = app(RoleAuthority::class)->grantableBy(auth()->user(), $campus);

        $this->assertTrue($grantable->contains('read subject'));
        $this->assertTrue($grantable->contains('read timetable'));
        $this->assertFalse($grantable->contains('read gradebook'));
        $this->assertFalse($grantable->contains('read exam'));
        $this->assertFalse($grantable->contains('manage grading scale'));
    }

    public function test_dead_permissions_stay_hidden_from_roles_ui(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        app(SetOrganizationOfferings::class)->set($organization, [Offering::Tuition, Offering::Preschool]);

        $this->platform_admin($campus);
        $grantable = app(RoleAuthority::class)->grantableBy(auth()->user(), $campus);

        $this->assertFalse($grantable->contains('read promotion'));
        $this->assertFalse($grantable->contains('view graduations'));
        $this->assertFalse($grantable->contains('manage graduation plan'));
        $this->assertFalse($grantable->contains('read ranking'));
        $this->assertFalse($grantable->contains('read boarding'));
        $this->assertFalse($grantable->contains('read library'));
    }
}
