<?php

namespace Tests\Feature;

use App\Actions\Autom8\EnsureTenantWhatsappChannel;
use App\Actions\Autom8\MirrorAutom8WhatsappConnection;
use App\Actions\Organization\GrantOrganizationMembership;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\WhatsappChannelStatus;
use App\Enums\WhatsappConnectionState;
use App\Livewire\OrganizationWhatsappConnect;
use App\Models\Autom8ConnectSession;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Models\WhatsappConnection;
use App\Services\Autom8\FakeAutom8PartnerClient;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsappCampusMirrorTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_org_default_mapping_writes_the_number_onto_the_organization_channel(): void
    {
        [$organization, $campus] = $this->organizationWithCampus();
        $orgChannel = app(EnsureTenantWhatsappChannel::class)->forOrganizationDefault($organization);
        $campusChannel = app(EnsureTenantWhatsappChannel::class)->forCampus($campus);

        app(MirrorAutom8WhatsappConnection::class)->mirror($organization, [
            'state' => 'connected',
            'messaging_account_id' => 'waba-org',
            'phone_numbers' => [[
                'phone_number_id' => 'phone-org',
                'display_phone_number' => '+91 90000 00001',
                'branch_keys' => ['org'],
            ]],
            'test_send_succeeded' => true,
            'webhook_received' => true,
        ]);

        $orgChannel->refresh();
        $campusChannel->refresh();

        $this->assertSame(WhatsappChannelStatus::Connected, $orgChannel->status);
        $this->assertSame('phone-org', $orgChannel->phone_number_id);
        $this->assertSame('+91 90000 00001', $orgChannel->display_phone_number);
        $this->assertSame(WhatsappChannelStatus::Disconnected, $campusChannel->status);
        $this->assertNull($campusChannel->phone_number_id);
        $this->assertNull($campusChannel->display_phone_number);
    }

    public function test_campus_mapping_writes_the_number_onto_the_matching_campus_channel(): void
    {
        [$organization, $campus] = $this->organizationWithCampus();
        $orgChannel = app(EnsureTenantWhatsappChannel::class)->forOrganizationDefault($organization);
        $orgChannel->forceFill([
            'status' => WhatsappChannelStatus::Connected,
            'phone_number_id' => 'phone-old-org',
            'display_phone_number' => '+91 90000 00009',
        ])->save();

        app(MirrorAutom8WhatsappConnection::class)->mirror($organization, [
            'state' => 'connected',
            'messaging_account_id' => 'waba-campus',
            'phone_numbers' => [[
                'phone_number_id' => 'phone-campus',
                'display_phone_number' => '+91 90000 00002',
                'branch_keys' => [$campus->public_id],
            ]],
            'test_send_succeeded' => true,
            'webhook_received' => true,
        ]);

        $campusChannel = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->where('campus_key', $campus->public_id)
            ->firstOrFail();
        $orgChannel->refresh();

        $this->assertSame(WhatsappChannelStatus::Connected, $campusChannel->status);
        $this->assertSame('phone-campus', $campusChannel->phone_number_id);
        $this->assertSame('+91 90000 00002', $campusChannel->display_phone_number);
        $this->assertSame('waba-campus', $campusChannel->waba_id);
        $this->assertSame(WhatsappChannelStatus::Disconnected, $orgChannel->status);
        $this->assertNull($orgChannel->phone_number_id);
        $this->assertNull($orgChannel->display_phone_number);
        $this->assertSame(
            WhatsappConnectionState::Connected,
            WhatsappConnection::query()->where('organization_id', $organization->id)->firstOrFail()->state,
        );
    }

    public function test_disconnect_clears_the_mapped_campus_number(): void
    {
        [$organization, $campus] = $this->organizationWithCampus();

        app(MirrorAutom8WhatsappConnection::class)->mirror($organization, [
            'state' => 'connected',
            'phone_numbers' => [[
                'phone_number_id' => 'phone-campus',
                'display_phone_number' => '+91 90000 00002',
                'branch_keys' => [$campus->public_id],
            ]],
            'test_send_succeeded' => true,
            'webhook_received' => true,
        ]);

        app(MirrorAutom8WhatsappConnection::class)->mirror($organization, [
            'state' => 'disconnected',
            'phone_numbers' => [],
            'test_send_succeeded' => false,
            'webhook_received' => false,
        ]);

        $campusChannel = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->where('campus_key', $campus->public_id)
            ->firstOrFail();

        $this->assertSame(WhatsappChannelStatus::Disconnected, $campusChannel->status);
        $this->assertNull($campusChannel->phone_number_id);
        $this->assertNull($campusChannel->display_phone_number);
    }

    public function test_connected_page_hides_connect_whatsapp_and_keeps_disconnect(): void
    {
        [$organization, $manager, $campus] = $this->manager();
        $fake = app(Autom8PartnerClient::class);
        $this->assertInstanceOf(FakeAutom8PartnerClient::class, $fake);
        $fake->connections[$organization->public_id] = [
            'external_org_id' => $organization->public_id,
            'state' => 'connected',
            'path' => 'A',
            'messaging_account_id' => 'waba-campus',
            'phone_numbers' => [[
                'phone_number_id' => 'phone-campus',
                'display_phone_number' => '+91 90000 00002',
                'branch_keys' => [$campus->public_id],
            ]],
            'checklist' => [],
            'template_counts' => ['approved' => 0, 'pending' => 0, 'rejected' => 0],
            'test_send_succeeded' => true,
            'webhook_received' => true,
        ];

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->assertSee('Connected')
            ->assertSee('WhatsApp number: +91 90000 00002')
            ->assertDontSee('wire:target="startConnect"', false)
            ->assertSee('Disconnect Autom8');
    }

    public function test_start_connect_is_refused_while_the_number_is_connected(): void
    {
        [$organization, $manager, $campus] = $this->manager();
        $fake = app(Autom8PartnerClient::class);
        $this->assertInstanceOf(FakeAutom8PartnerClient::class, $fake);
        $fake->connections[$organization->public_id] = [
            'external_org_id' => $organization->public_id,
            'state' => 'connected',
            'path' => 'A',
            'phone_numbers' => [[
                'phone_number_id' => 'phone-campus',
                'display_phone_number' => '+91 90000 00002',
                'branch_keys' => [$campus->public_id],
            ]],
            'checklist' => [],
            'template_counts' => ['approved' => 0, 'pending' => 0, 'rejected' => 0],
            'test_send_succeeded' => true,
            'webhook_received' => true,
        ];

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->call('startConnect')
            ->assertHasErrors(['connect'])
            ->assertSee('This WhatsApp number is already connected. Disconnect Autom8 before connecting a different sender.');

        $this->assertSame(0, Autom8ConnectSession::query()->where('organization_id', $organization->id)->count());
    }

    /**
     * @return array{0: Organization, 1: School}
     */
    private function organizationWithCampus(): array
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);

        return [$organization, $campus];
    }

    /**
     * @return array{0: Organization, 1: User, 2: School}
     */
    private function manager(): array
    {
        [$organization, $campus] = $this->organizationWithCampus();
        $manager = $this->memberOf($campus, User::factory()->create());
        app(GrantOrganizationMembership::class)->grant($manager, $organization);
        school_context()->set($campus, remember: false);
        $manager->givePermissionTo(['whatsapp connect', 'read whatsapp channels']);

        return [$organization, $manager, $campus];
    }
}
