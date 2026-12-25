<?php

namespace Tests\Feature;

use App\Actions\Autom8\CaptureGuardianMarketingConsent;
use App\Actions\Autom8\MirrorAutom8WhatsappConnection;
use App\Actions\Autom8\RecordGuardianMarketingConsent;
use App\Actions\Organization\GrantOrganizationMembership;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\WhatsappChannelStatus;
use App\Enums\WhatsappConnectionState;
use App\Livewire\OrganizationWhatsappConnect;
use App\Models\GuardianMarketingConsent;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Models\WhatsappConnection;
use App\Services\Autom8\Autom8PartnerRequestSigner;
use App\Services\Autom8\FakeAutom8PartnerClient;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsappOnboardingPhase2bTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_connection_page_mirrors_autom8_and_lists_guardian_status(): void
    {
        [$organization, $manager] = $this->manager();

        $this->actingAs($manager)
            ->withSession(['school_context_id' => School::query()->where('organization_id', $organization->id)->value('id')])
            ->get(route('organizations.whatsapp', $organization))
            ->assertOk()
            ->assertSee('Connect WhatsApp')
            ->assertSee('Not linked')
            ->assertSee('Guardian marketing status')
            ->assertSee('Business verification');
    }

    public function test_claim_does_not_mark_the_channel_connected(): void
    {
        [$organization, $manager] = $this->manager();

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->call('startConnect')
            ->assertHasNoErrors();

        $session = $organization->fresh();
        $this->assertNotNull($session);

        $channel = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->where('campus_key', TenantWhatsappChannel::ORG_CAMPUS_KEY)
            ->firstOrFail();

        $this->assertNotSame(WhatsappChannelStatus::Connected, $channel->status);
    }

    public function test_connection_changed_webhook_updates_the_mirror(): void
    {
        config([
            'autom8.verify_public_keys' => [
                'bodhini-contract-fixture-1' => 'a4c0c6f1b0cf5551fa3be106f8fde28bd4179361ddb10744f76cf77ef66f1ee9',
            ],
            'autom8.partner_key_id' => 'bodhini-contract-fixture-1',
            'autom8.partner_private_key_seed_hex' => '5f9d0afb731429c1495b480b04e425a6ab35d03f5e545c90ed53f59e23a2bebf',
        ]);

        $organization = Organization::factory()->create();
        $body = json_encode([
            'event' => 'connection.changed',
            'external_org_id' => $organization->public_id,
            'connection' => [
                'state' => 'action_required',
                'reason' => 'otp_not_received',
                'next_step' => 'Request the code again.',
                'path' => 'A',
                'template_counts' => ['approved' => 2, 'pending' => 1, 'rejected' => 0],
                'quality_rating' => 'GREEN',
                'messaging_limit_tier' => 'TIER_1K',
                'business_verification_complete' => true,
                'test_send_succeeded' => false,
                'webhook_received' => false,
            ],
        ], JSON_THROW_ON_ERROR);

        $path = '/api/v1/autom8/partner/connection-changed';
        $signed = app(Autom8PartnerRequestSigner::class)->sign('POST', $path, $body);

        $this->call(
            'POST',
            $path,
            server: $this->transformHeadersToServerVars([
                'X-Autom8-Key-Id' => $signed['kid'],
                'X-Autom8-Timestamp' => $signed['timestamp'],
                'X-Autom8-Nonce' => $signed['nonce'],
                'X-Autom8-Signature' => $signed['signature'],
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]),
            content: $body,
        )->assertOk();

        $mirror = WhatsappConnection::query()->where('organization_id', $organization->id)->firstOrFail();
        $this->assertSame(WhatsappConnectionState::ActionRequired, $mirror->state);
        $this->assertSame('otp_not_received', $mirror->reason);
        $this->assertTrue($mirror->business_verification_complete);
    }

    public function test_connected_mirror_requires_test_send_and_webhook_flags_from_autom8(): void
    {
        $organization = Organization::factory()->create();

        app(MirrorAutom8WhatsappConnection::class)->mirror($organization, [
            'state' => 'signup_in_progress',
            'test_send_succeeded' => true,
            'webhook_received' => false,
        ]);

        $this->assertSame(
            WhatsappConnectionState::SignupInProgress,
            WhatsappConnection::query()->where('organization_id', $organization->id)->firstOrFail()->state,
        );

        app(MirrorAutom8WhatsappConnection::class)->mirror($organization, [
            'state' => 'connected',
            'test_send_succeeded' => true,
            'webhook_received' => true,
        ]);

        $this->assertSame(
            WhatsappConnectionState::Connected,
            WhatsappConnection::query()->where('organization_id', $organization->id)->firstOrFail()->state,
        );
    }

    public function test_staff_consent_cannot_override_an_opt_out(): void
    {
        [$organization, $manager] = $this->manager();
        $guardian = User::factory()->create(['phone' => '+919811100001']);

        app(RecordGuardianMarketingConsent::class)->recordOptIn($organization, $guardian->phone, 'portal', $guardian);
        app(RecordGuardianMarketingConsent::class)->recordOptOut($organization, $guardian->phone, 'marketing');

        $fake = app(Autom8PartnerClient::class);
        $this->assertInstanceOf(FakeAutom8PartnerClient::class, $fake);
        $fake->optedOut[$organization->public_id.'|'.$guardian->phone] = true;

        $this->expectException(InvalidArgumentException::class);
        app(CaptureGuardianMarketingConsent::class)->capture(
            $organization,
            (string) $guardian->phone,
            'admission_form',
            'form-9',
            $manager,
        );
    }

    public function test_guardian_whatsapp_reply_can_opt_back_in(): void
    {
        $organization = Organization::factory()->create();
        $phone = '+919811100002';

        app(RecordGuardianMarketingConsent::class)->recordOptOut($organization, $phone, 'marketing');
        app(RecordGuardianMarketingConsent::class)->recordOptIn($organization, $phone, 'whatsapp_reply');

        $record = GuardianMarketingConsent::query()
            ->where('organization_id', $organization->id)
            ->where('phone_e164', $phone)
            ->firstOrFail();

        $this->assertSame('opted_in', $record->marketingStatus());
    }

    public function test_staff_capture_stores_evidence_when_the_guardian_has_not_opted_out(): void
    {
        [$organization, $manager] = $this->manager();
        $phone = '+919811100003';

        $record = app(CaptureGuardianMarketingConsent::class)->capture(
            $organization,
            $phone,
            'admission_form',
            'admission-22',
            $manager,
        );

        $this->assertSame('admission-22', $record->form_id);
        $this->assertSame($manager->name, $record->captured_by);
        $this->assertNotNull($record->captured_at);
        $this->assertSame('opted_in', $record->marketingStatus());
    }

    public function test_disconnect_export_does_not_claim_the_waba_was_deleted(): void
    {
        [$organization, $manager] = $this->manager();

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->call('disconnectWhatsapp')
            ->assertHasNoErrors()
            ->assertSee('was not deleted');

        $this->assertSame(
            WhatsappConnectionState::Disconnected,
            WhatsappConnection::query()->where('organization_id', $organization->id)->firstOrFail()->state,
        );
    }

    public function test_disconnect_timeout_still_mirrors_autom8_when_the_partner_call_fails(): void
    {
        [$organization, $manager] = $this->manager();

        $this->mock(Autom8PartnerClient::class, function ($mock) use ($organization): void {
            $mock->shouldReceive('getConnection')
                ->andReturn([
                    'external_org_id' => $organization->public_id,
                    'state' => 'disconnected',
                    'path' => 'G',
                    'phone_numbers' => [],
                    'checklist' => [],
                    'template_counts' => ['approved' => 0, 'pending' => 0, 'rejected' => 0],
                    'test_send_succeeded' => true,
                    'webhook_received' => false,
                    'next_step' => 'Autom8 access is removed. The school still owns the Messaging account.',
                ]);
            $mock->shouldReceive('disconnectConnection')
                ->once()
                ->andThrow(new ConnectionException('Operation timed out'));
            $mock->shouldReceive('listLinkedContacts')->andReturn([]);
        });

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->call('disconnectWhatsapp')
            ->assertHasErrors(['connect'])
            ->assertSee('Connect WhatsApp')
            ->assertSee('wire:target="startConnect"', false);

        $this->assertSame(
            WhatsappConnectionState::Disconnected,
            WhatsappConnection::query()->where('organization_id', $organization->id)->firstOrFail()->state,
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
