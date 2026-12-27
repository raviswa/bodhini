<?php

namespace Tests\Feature;

use App\Actions\Organization\GrantOrganizationMembership;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Livewire\Layouts\Menu;
use App\Livewire\OrganizationWhatsappConnect;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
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
            ->assertSee('Connect WhatsApp')
            ->assertSee('wire:target="startConnect"', false);

        $this->assertDatabaseHas('tenant_whatsapp_channels', [
            'organization_id' => $organization->id,
            'campus_key' => TenantWhatsappChannel::ORG_CAMPUS_KEY,
        ]);
    }

    public function test_the_organization_page_and_sidebar_offer_school_whatsapp(): void
    {
        $organization = Organization::query()->firstOrFail();
        $whatsappUrl = route('organizations.whatsapp', $organization);

        $this->platform_admin()
            ->get(route('organizations.show', $organization))
            ->assertOk()
            ->assertSee('School WhatsApp')
            ->assertSee($whatsappUrl, false)
            ->assertSee(route('organizations.marketing', $organization), false);

        Livewire::test(Menu::class)
            ->assertSee('School WhatsApp')
            ->assertSee($whatsappUrl, false)
            ->assertSee('Marketing')
            ->assertSee(route('organizations.marketing', $organization), false);
    }

    public function test_school_setup_links_to_school_whatsapp_when_the_person_can_open_the_organization(): void
    {
        $school = $this->workingSchool();
        $organization = $school->organization;
        $this->assertNotNull($organization);

        $this->platform_admin($school)
            ->get(route('schools.settings'))
            ->assertOk()
            ->assertSee(route('organizations.whatsapp', $organization), false);
    }

    public function test_school_setup_hides_school_whatsapp_when_the_person_cannot_open_the_organization(): void
    {
        $school = $this->workingSchool();
        $organization = $school->organization;
        $this->assertNotNull($organization);

        $this->authorized_user(['manage school settings'], $school)
            ->get(route('schools.settings'))
            ->assertOk()
            ->assertDontSee(route('organizations.whatsapp', $organization), false);
    }

    public function test_connect_shows_an_error_when_autom8_cannot_start_signup(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $manager = $this->memberOf($campus, User::factory()->create());
        app(GrantOrganizationMembership::class)->grant($manager, $organization);
        school_context()->set($campus, remember: false);
        $manager->givePermissionTo(['whatsapp connect', 'read whatsapp channels']);

        $this->mock(Autom8PartnerClient::class, function ($mock): void {
            $mock->shouldReceive('createConnectSession')
                ->once()
                ->andThrow(new RuntimeException('AUTOM8 partner signing key is not configured.'));
        });

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->call('startConnect')
            ->assertHasErrors(['connect'])
            ->assertSee('WhatsApp setup could not start. Autom8 is unavailable or not configured on this server.');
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
