<?php

namespace Tests\Feature;

use App\Actions\Autom8\ImportAutom8GuardianConsent;
use App\Actions\Autom8\LinkExistingAutom8Whatsapp;
use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\Organization\GrantOrganizationMembership;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\WhatsappConnectionState;
use App\Livewire\OrganizationWhatsappConnect;
use App\Models\Autom8ConnectSession;
use App\Models\GuardianMarketingConsent;
use App\Models\Organization;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Models\WhatsappConnection;
use App\Services\Autom8\FakeAutom8PartnerClient;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class WhatsappLinkExistingPilotTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_unmapped_organization_whatsapp_page_shows_not_linked(): void
    {
        $organization = Organization::factory()->create();
        School::factory()->create(['organization_id' => $organization->id]);

        $this->platform_admin()
            ->get(route('organizations.whatsapp', $organization))
            ->assertOk()
            ->assertSee('Not linked')
            ->assertSee('No WhatsApp number is linked to this school.')
            ->assertSee('This school is not linked to an Autom8 WhatsApp tenant.')
            ->assertSee('Link existing number')
            ->assertDontSee('Change WhatsApp number')
            ->assertSee('Do not use it for a number that is already live on Autom8.')
            ->assertDontSee('Server Error');
    }

    public function test_link_existing_from_the_page_does_not_start_embedded_signup(): void
    {
        $organization = Organization::factory()->create();
        School::factory()->create(['organization_id' => $organization->id]);

        $this->platform_admin();

        Livewire::test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->set('autom8_tenant_id', '236afefe-aee1-4656-ae90-a8f94592d8ed')
            ->call('linkExisting')
            ->assertHasNoErrors()
            ->assertSee('WhatsApp number: 918248261386')
            ->assertSee('Linked to the existing Autom8 number')
            ->assertSee('Change WhatsApp number')
            ->assertSee('918248261386');

        $this->assertSame(0, Autom8ConnectSession::query()->count());
        $this->assertSame(
            'link_existing',
            WhatsappConnection::query()->where('organization_id', $organization->id)->firstOrFail()->path,
        );
    }

    public function test_link_existing_shows_an_error_when_autom8_is_unavailable(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $manager = $this->memberOf($campus, User::factory()->create());
        app(GrantOrganizationMembership::class)->grant($manager, $organization);
        school_context()->set($campus, remember: false);
        $manager->givePermissionTo(['whatsapp connect', 'read whatsapp channels']);

        $this->mock(Autom8PartnerClient::class, function ($mock): void {
            $mock->shouldReceive('getConnection')
                ->andReturn([
                    'state' => 'not_linked',
                    'phone_numbers' => [],
                    'checklist' => [],
                    'template_counts' => ['approved' => 0, 'pending' => 0, 'rejected' => 0],
                ]);
            $mock->shouldReceive('linkExistingConnection')
                ->once()
                ->andThrow(new RuntimeException('AUTOM8 partner signing key is not configured.'));
            $mock->shouldReceive('createConnectSession')->never();
        });

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->set('autom8_tenant_id', '236afefe-aee1-4656-ae90-a8f94592d8ed')
            ->call('linkExisting')
            ->assertHasErrors(['autom8_tenant_id'])
            ->assertSee('WhatsApp setup could not start. Autom8 is unavailable or not configured on this server.');

        $this->assertSame(0, Autom8ConnectSession::query()->count());
    }

    public function test_link_existing_shows_the_linked_number_and_stays_pending_without_proof(): void
    {
        $organization = Organization::factory()->create();
        School::factory()->create(['organization_id' => $organization->id]);

        $connection = app(LinkExistingAutom8Whatsapp::class)->link(
            $organization,
            '236afefe-aee1-4656-ae90-a8f94592d8ed',
        );

        $this->assertSame(WhatsappConnectionState::SignupInProgress, $connection->state);
        $this->assertSame('link_existing', $connection->path);
        $this->assertFalse($connection->test_send_succeeded);
        $this->assertFalse($connection->webhook_received);

        $channel = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->where('campus_key', TenantWhatsappChannel::ORG_CAMPUS_KEY)
            ->firstOrFail();
        $this->assertNotNull($channel->autom8_channel_id);
        $this->assertSame('phone-linked', $channel->phone_number_id);

        $this->platform_admin()
            ->get(route('organizations.whatsapp', $organization))
            ->assertOk()
            ->assertSee('WhatsApp number: 918248261386')
            ->assertSee('Linked to the existing Autom8 number')
            ->assertSee('Change WhatsApp number')
            ->assertSee('918248261386');
    }

    public function test_change_whatsapp_number_unlinks_the_current_number_without_starting_signup(): void
    {
        $organization = Organization::factory()->create();
        School::factory()->create(['organization_id' => $organization->id]);

        app(LinkExistingAutom8Whatsapp::class)->link(
            $organization,
            '236afefe-aee1-4656-ae90-a8f94592d8ed',
        );

        $this->platform_admin();

        Livewire::test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->call('changeWhatsappNumber')
            ->assertHasNoErrors()
            ->assertSee('No WhatsApp number is linked to this school.')
            ->assertDontSee('WhatsApp number: 918248261386')
            ->assertDontSee('Change WhatsApp number');

        $this->assertSame(0, Autom8ConnectSession::query()->count());
        $this->assertNull(
            TenantWhatsappChannel::query()
                ->where('organization_id', $organization->id)
                ->where('campus_key', TenantWhatsappChannel::ORG_CAMPUS_KEY)
                ->firstOrFail()
                ->display_phone_number,
        );
    }

    public function test_connected_mirror_requires_test_send_and_webhook_flags(): void
    {
        $organization = Organization::factory()->create();
        $fake = app(Autom8PartnerClient::class);
        $this->assertInstanceOf(FakeAutom8PartnerClient::class, $fake);

        app(LinkExistingAutom8Whatsapp::class)->link($organization, 'tenant-school');
        $fake->connections[$organization->public_id] = [
            ...$fake->connections[$organization->public_id],
            'state' => 'connected',
            'test_send_succeeded' => true,
            'webhook_received' => true,
        ];

        $this->platform_admin()
            ->get(route('organizations.whatsapp', $organization))
            ->assertOk()
            ->assertSee('Connected')
            ->assertDontSee('wire:target="startConnect"', false)
            ->assertSee('Disconnect Autom8');

        $this->assertSame(
            WhatsappConnectionState::Connected,
            WhatsappConnection::query()->where('organization_id', $organization->id)->firstOrFail()->state,
        );
    }

    public function test_consent_import_matches_e164_and_never_promotes_unknown(): void
    {
        $school = $this->workingSchool();
        $organization = $school->organization;
        $this->assertNotNull($organization);

        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $guardian = User::factory()->create(['phone' => '8248261386']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $this->memberOf($school));

        $fake = app(Autom8PartnerClient::class);
        $this->assertInstanceOf(FakeAutom8PartnerClient::class, $fake);
        $fake->contacts[$organization->public_id] = [
            [
                'phone_e164' => '+918248261386',
                'status' => 'unknown',
                'source' => null,
                'captured_at' => null,
            ],
            [
                'phone_e164' => '+919800000099',
                'status' => 'opted_out',
                'source' => 'whatsapp_reply',
                'captured_at' => '2026-10-01T10:00:00+05:30',
            ],
            [
                'phone_e164' => '+918248261386',
                'status' => 'opted_out',
                'source' => 'whatsapp_reply',
                'captured_at' => '2026-10-02T10:00:00+05:30',
            ],
        ];

        $report = app(ImportAutom8GuardianConsent::class)->import($organization);

        $this->assertSame('opted_out', $report['imported'][0]['status']);
        $this->assertSame('+919800000099', $report['unmatched'][0]['phone_e164']);
        $this->assertSame('unknown', $report['skipped_unknown'][0]['status']);

        $stored = GuardianMarketingConsent::query()
            ->where('organization_id', $organization->id)
            ->where('phone_e164', '+918248261386')
            ->firstOrFail();
        $this->assertSame('opted_out', $stored->marketingStatus());
        $this->assertSame('whatsapp_reply', $stored->source);
        $this->assertNull(
            GuardianMarketingConsent::query()
                ->where('organization_id', $organization->id)
                ->where('phone_e164', '+918248261386')
                ->whereNotNull('opted_in_at')
                ->whereNull('opted_out_at')
                ->first(),
        );
    }

    public function test_an_unrelated_organization_stays_not_linked(): void
    {
        $linked = Organization::factory()->create();
        $other = Organization::factory()->create();
        School::factory()->create(['organization_id' => $linked->id]);
        School::factory()->create(['organization_id' => $other->id]);

        app(LinkExistingAutom8Whatsapp::class)->link($linked, 'tenant-school');

        $this->platform_admin()
            ->get(route('organizations.whatsapp', $other))
            ->assertOk()
            ->assertSee('Not linked');
    }
}
