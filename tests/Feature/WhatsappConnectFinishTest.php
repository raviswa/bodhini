<?php

namespace Tests\Feature;

use App\Actions\Autom8\BeginAutom8WhatsappConnect;
use App\Actions\Autom8\MirrorAutom8WhatsappConnection;
use App\Actions\Autom8\RecordAutom8ConnectCallback;
use App\Actions\Organization\GrantOrganizationMembership;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\AuditAction;
use App\Enums\WhatsappChannelStatus;
use App\Enums\WhatsappConnectionState;
use App\Livewire\OrganizationWhatsappConnect;
use App\Models\AuditEvent;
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

class WhatsappConnectFinishTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_claim_still_works_after_the_handshake_window_if_autom8_already_finished_signup(): void
    {
        [$organization, $manager] = $this->manager();

        $session = app(BeginAutom8WhatsappConnect::class)->beginOrgDefault($organization, $manager);

        app(RecordAutom8ConnectCallback::class)->record([
            'state' => $session->state,
            'workspace_id' => 'workspace-1',
            'channel_id' => 'channel-1',
        ]);

        $this->travel(11)->minutes();

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->assertSee('Complete connection')
            ->call('claimCredentials')
            ->assertHasNoErrors();

        $channel = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->where('campus_key', TenantWhatsappChannel::ORG_CAMPUS_KEY)
            ->firstOrFail();

        $this->assertSame(WhatsappChannelStatus::Pending, $channel->status);
        $this->assertNotNull($channel->api_key);
        $this->assertNotNull($session->fresh()->claimed_at);
    }

    public function test_connection_test_send_does_not_mark_the_number_connected_without_a_webhook(): void
    {
        [$organization, $manager] = $this->manager();

        app(MirrorAutom8WhatsappConnection::class)->mirror($organization, [
            'state' => 'signup_in_progress',
            'path' => 'A',
            'messaging_account_id' => '1176107885227390',
            'phone_numbers' => [[
                'phone_number_id' => '1147930248409633',
                'display_phone_number' => null,
                'branch_keys' => ['org'],
            ]],
            'test_send_succeeded' => false,
            'webhook_received' => false,
        ]);

        $fake = app(Autom8PartnerClient::class);
        $this->assertInstanceOf(FakeAutom8PartnerClient::class, $fake);
        $fake->connections[$organization->public_id] = [
            'external_org_id' => $organization->public_id,
            'state' => 'signup_in_progress',
            'path' => 'A',
            'messaging_account_id' => '1176107885227390',
            'phone_numbers' => [[
                'phone_number_id' => '1147930248409633',
                'display_phone_number' => null,
                'branch_keys' => ['org'],
            ]],
            'test_send_succeeded' => false,
            'webhook_received' => false,
        ];

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->assertSee('Send connection test')
            ->call('sendTestMessage')
            ->assertHasNoErrors();

        $connection = WhatsappConnection::query()->where('organization_id', $organization->id)->firstOrFail();
        $this->assertTrue($connection->test_send_succeeded);
        $this->assertFalse($connection->webhook_received);
        $this->assertSame(WhatsappConnectionState::SignupInProgress, $connection->state);
        $this->assertTrue(
            AuditEvent::query()->where('action', AuditAction::WhatsappConnectTestSent)->exists(),
        );
    }

    /**
     * @return array{0: Organization, 1: User}
     */
    private function manager(): array
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $manager = $this->memberOf($campus, User::factory()->create());
        app(GrantOrganizationMembership::class)->grant($manager, $organization);
        school_context()->set($campus, remember: false);
        $manager->givePermissionTo(['whatsapp connect', 'read whatsapp channels']);

        return [$organization, $manager];
    }
}
