<?php

namespace Tests\Feature\Offerings;

use App\Actions\Modules\SetModuleSupportOverride;
use App\Actions\Offerings\SetOrganizationOfferings;
use App\Enums\AuditAction;
use App\Enums\Offering;
use App\Livewire\ToggleModuleSupportOverride;
use App\Models\AuditEvent;
use App\Models\Organization;
use App\Models\School;
use App\Services\Modules\ModuleRegistry;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class ModuleSupportOverrideTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_platform_admin_can_reveal_deprecated_modules_with_override(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        app(SetOrganizationOfferings::class)->set($organization, [Offering::Preschool]);

        $this->platform_admin($campus);

        $registry = app(ModuleRegistry::class);
        $this->assertFalse($registry->enabled('groups', $campus));

        app(SetModuleSupportOverride::class)->set(true);

        $this->assertTrue($registry->enabled('groups', $campus));
        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::ModuleSupportOverrideChanged->value,
        ]);

        $this->get(route('cohorts.index'))->assertOk();
    }

    public function test_non_platform_user_cannot_activate_override(): void
    {
        $this->authorized_user(['manage school settings']);

        $this->expectException(InvalidArgumentException::class);

        app(SetModuleSupportOverride::class)->set(true);
    }

    public function test_toggle_component_is_platform_only(): void
    {
        $this->authorized_user(['manage school settings']);

        Livewire::test(ToggleModuleSupportOverride::class)->assertNotFound();
    }

    public function test_toggle_component_updates_session_for_platform_admin(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        app(SetOrganizationOfferings::class)->set($organization, [Offering::Preschool]);

        $this->platform_admin($campus);

        Livewire::test(ToggleModuleSupportOverride::class)
            ->assertSet('active', false)
            ->set('active', true)
            ->assertSet('active', true);

        $this->assertTrue(app(ModuleRegistry::class)->enabled('gradebooks', $campus));
        $this->assertNotNull(
            AuditEvent::query()->where('action', AuditAction::ModuleSupportOverrideChanged)->first(),
        );
    }
}
