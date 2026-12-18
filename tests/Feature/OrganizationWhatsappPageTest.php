<?php

namespace Tests\Feature;

use App\Actions\Organization\GrantOrganizationMembership;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationWhatsappPageTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_platform_admin_can_open_school_whatsapp_page(): void
    {
        $organization = Organization::factory()->create();
        School::factory()->create(['organization_id' => $organization->id]);

        $this->platform_admin()
            ->get(route('organizations.whatsapp', $organization))
            ->assertOk()
            ->assertSee('School WhatsApp')
            ->assertSee('Connect School WhatsApp');

        $this->assertDatabaseHas('tenant_whatsapp_channels', [
            'organization_id' => $organization->id,
            'campus_key' => TenantWhatsappChannel::ORG_CAMPUS_KEY,
        ]);
    }

    public function test_organization_manager_with_connect_permission_can_open_page(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $manager = $this->memberOf($campus);
        app(GrantOrganizationMembership::class)->grant($manager, $organization);
        $manager->givePermissionTo(['whatsapp connect', 'read whatsapp channels']);

        $this->actingAs($manager)
            ->withSession(['school_context_id' => $campus->id])
            ->get(route('organizations.whatsapp', $organization))
            ->assertOk()
            ->assertSee('Before you connect')
            ->assertSee('Organization default');
    }
}
