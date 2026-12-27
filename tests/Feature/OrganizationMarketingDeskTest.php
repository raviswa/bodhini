<?php

namespace Tests\Feature;

use App\Actions\Autom8\CancelOrganizationMarketingBroadcast;
use App\Actions\Autom8\PreviewOrganizationMarketingBroadcast;
use App\Actions\Autom8\RecordGuardianMarketingConsent;
use App\Actions\Autom8\SendOrganizationMarketingBroadcast;
use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\Organization\GrantOrganizationMembership;
use App\Contracts\Autom8\Autom8Client;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\AuditAction;
use App\Enums\WhatsappTemplateBindingStatus;
use App\Enums\WhatsappTemplateCategory;
use App\Exceptions\InvalidValueException;
use App\Livewire\Layouts\Menu;
use App\Livewire\OrganizationMarketingDesk;
use App\Livewire\OrganizationWhatsappConnect;
use App\Models\AuditEvent;
use App\Models\Autom8OutboxEvent;
use App\Models\Organization;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Models\WhatsappTemplateBinding;
use App\Services\Autom8\FakeAutom8Client;
use App\Services\Autom8\FakeAutom8PartnerClient;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class OrganizationMarketingDeskTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_platform_admin_can_open_the_marketing_page(): void
    {
        $organization = Organization::factory()->create();
        School::factory()->create(['organization_id' => $organization->id]);

        $this->platform_admin()
            ->get(route('organizations.marketing', $organization))
            ->assertOk()
            ->assertSee('Marketing')
            ->assertSee('Send a campaign')
            ->assertSee('Marketing template')
            ->assertSee('An opt-out at any campus blocks marketing to that phone for the whole organization.');
    }

    public function test_the_organization_page_and_sidebar_offer_marketing(): void
    {
        $organization = Organization::query()->firstOrFail();
        $marketingUrl = route('organizations.marketing', $organization);

        $this->platform_admin()
            ->get(route('organizations.show', $organization))
            ->assertOk()
            ->assertSee('Marketing')
            ->assertSee($marketingUrl, false);

        Livewire::test(Menu::class)
            ->assertSee('Marketing')
            ->assertSee($marketingUrl, false);
    }

    public function test_marketing_defaults_to_the_connected_campus_when_the_organization_channel_cannot_send(): void
    {
        [$organization, $campus, $channel] = $this->connectedCampusChannel();

        $fake = app(Autom8PartnerClient::class);
        $this->assertInstanceOf(FakeAutom8PartnerClient::class, $fake);
        $fake->connections[$organization->public_id] = [
            'external_org_id' => $organization->public_id,
            'state' => 'connected',
            'path' => 'A',
            'messaging_account_id' => 'waba-campus',
            'phone_numbers' => [[
                'phone_number_id' => 'phone-campus',
                'display_phone_number' => $channel->display_phone_number,
                'branch_keys' => [$campus->public_id],
            ]],
            'checklist' => [],
            'template_counts' => ['approved' => 0, 'pending' => 0, 'rejected' => 0],
            'test_send_succeeded' => true,
            'webhook_received' => true,
        ];

        $this->platform_admin($campus);

        Livewire::test(OrganizationMarketingDesk::class, ['organization' => $organization])
            ->assertSet('sender_scope', (string) $campus->id)
            ->assertSee($channel->display_phone_number);

        Livewire::test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->assertSet('sender_scope', (string) $campus->id)
            ->assertSee('Marketing module')
            ->assertSee('Open marketing');
    }

    public function test_sync_audience_replaces_opted_in_contacts(): void
    {
        [$organization, $campus, $channel, $guardian] = $this->campusWithOptedInGuardian();

        $this->platform_admin($campus);

        Livewire::test(OrganizationMarketingDesk::class, ['organization' => $organization])
            ->call('syncAudience')
            ->assertHasNoErrors();

        $fake = app(Autom8Client::class);
        $this->assertInstanceOf(FakeAutom8Client::class, $fake);
        $this->assertCount(1, $fake->audiencesById);
        $this->assertSame($guardian->phone, array_values($fake->audiencesById)[0][0]['phone']);
        $this->assertTrue($channel->fresh()->canSendMessages());
    }

    public function test_send_queues_only_opted_in_guardians(): void
    {
        $this->travelTo(now()->timezone('Asia/Kolkata')->setTime(10, 0));

        [$organization, $campus, $channel, $optedIn] = $this->campusWithOptedInGuardian();
        $unknown = $this->guardianForCampus($campus, '+919911199977');
        $optedOut = $this->guardianForCampus($campus, '+919911199966');
        app(RecordGuardianMarketingConsent::class)->recordOptIn($organization, $optedOut->phone, 'portal');
        app(RecordGuardianMarketingConsent::class)->recordOptOut($organization, $optedOut->phone, 'marketing');

        $this->platform_admin($campus);
        $actor = auth()->user();
        $this->assertInstanceOf(User::class, $actor);

        AuditEvent::query()->create([
            'school_id' => $campus->id,
            'action' => AuditAction::MarketingBroadcastQueued,
            'context' => ['staff_only' => true],
        ]);

        $result = app(SendOrganizationMarketingBroadcast::class)->send(
            $organization,
            $channel,
            $campus,
            'Open day',
            'Visit the campus on Saturday.',
            $actor,
        );

        $this->assertSame(1, $result['queued']);
        $this->assertSame(2, $result['skipped']);
        $this->assertSame(1, Autom8OutboxEvent::query()->count());
        $this->assertSame($optedIn->phone, Autom8OutboxEvent::query()->firstOrFail()->payload['recipient']);
        $this->assertSame('marketing', Autom8OutboxEvent::query()->firstOrFail()->payload['category_intent']);
        $this->assertNotSame($unknown->phone, Autom8OutboxEvent::query()->firstOrFail()->payload['recipient']);
        $this->assertFalse($result['staff_only']);
    }

    public function test_the_first_live_campaign_goes_only_to_opted_in_staff(): void
    {
        $this->travelTo(now()->timezone('Asia/Kolkata')->setTime(10, 0));

        [$organization, $campus, $channel, $guardian] = $this->campusWithOptedInGuardian();
        $staff = $this->memberOf($campus);
        $staff->forceFill(['phone' => '+919911100001'])->save();
        app(RecordGuardianMarketingConsent::class)->recordOptIn($organization, $staff->phone, 'portal');

        $this->platform_admin($campus);

        $preview = app(PreviewOrganizationMarketingBroadcast::class)->preview($organization, $channel, $campus);
        $this->assertTrue($preview['staff_only']);
        $this->assertSame(1, $preview['audience_size']);
        $this->assertSame($staff->phone, $preview['recipients'][0]['phone']);

        $result = app(SendOrganizationMarketingBroadcast::class)->send(
            $organization,
            $channel,
            $campus,
            'Staff check',
            'Please confirm this staff-only campaign.',
            auth()->user(),
        );

        $this->assertTrue($result['staff_only']);
        $this->assertSame(1, $result['queued']);
        $this->assertSame($staff->phone, Autom8OutboxEvent::query()->firstOrFail()->payload['recipient']);
        $this->assertNotSame($guardian->phone, Autom8OutboxEvent::query()->firstOrFail()->payload['recipient']);
    }

    public function test_preview_reports_exclusions_and_cancel_stops_pending_sends(): void
    {
        $this->travelTo(now()->timezone('Asia/Kolkata')->setTime(10, 0));

        [$organization, $campus, $channel] = $this->campusWithOptedInGuardian();
        $this->guardianForCampus($campus, '+919911199977');
        AuditEvent::query()->create([
            'school_id' => $campus->id,
            'action' => AuditAction::MarketingBroadcastQueued,
            'context' => ['staff_only' => true],
        ]);

        $preview = app(PreviewOrganizationMarketingBroadcast::class)->preview($organization, $channel, $campus);
        $this->assertFalse($preview['staff_only']);
        $this->assertSame(1, $preview['audience_size']);
        $this->assertGreaterThanOrEqual(1, $preview['excluded_consent']);
        $this->assertSame(0, $preview['excluded_quiet_hours']);
        $this->assertEqualsWithDelta(0.78, $preview['estimated_cost_inr'], 0.02);

        $this->platform_admin($campus);
        Queue::fake();
        app(SendOrganizationMarketingBroadcast::class)->send(
            $organization,
            $channel,
            $campus,
            'Open day',
            'Visit the campus on Saturday.',
            auth()->user(),
        );

        $this->assertSame(1, Autom8OutboxEvent::query()->count());
        $this->assertSame('pending', Autom8OutboxEvent::query()->firstOrFail()->status->value);

        $cancelled = app(CancelOrganizationMarketingBroadcast::class)->cancel($organization, $channel, auth()->user());
        $this->assertSame(1, $cancelled);
        $this->assertSame('skipped', Autom8OutboxEvent::query()->firstOrFail()->status->value);
    }

    public function test_quiet_hours_block_a_marketing_send(): void
    {
        $this->travelTo(now()->timezone('Asia/Kolkata')->setTime(22, 0));

        [$organization, $campus, $channel] = $this->campusWithOptedInGuardian();

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Marketing messages wait until 08:00.');

        app(SendOrganizationMarketingBroadcast::class)->send(
            $organization,
            $channel,
            $campus,
            'Open day',
            'Visit the campus on Saturday.',
        );
    }

    public function test_another_organization_cannot_open_marketing(): void
    {
        $organization = Organization::factory()->create();
        School::factory()->create(['organization_id' => $organization->id]);

        $other = Organization::factory()->create();
        $otherCampus = School::factory()->create(['organization_id' => $other->id]);
        $manager = $this->memberOf($otherCampus);
        app(GrantOrganizationMembership::class)->grant($manager, $other);

        $this->actingAs($manager)
            ->withSession(['school_context_id' => $otherCampus->id])
            ->get(route('organizations.marketing', $organization))
            ->assertForbidden();
    }

    /**
     * @return array{0: Organization, 1: School, 2: TenantWhatsappChannel}
     */
    private function connectedCampusChannel(): array
    {
        $school = $this->workingSchool();
        $organization = $school->organization;
        $this->assertInstanceOf(Organization::class, $organization);

        school_context()->set($school, remember: false);

        TenantWhatsappChannel::factory()->forOrganization($organization)->create([
            'campus_key' => TenantWhatsappChannel::ORG_CAMPUS_KEY,
            'marketing_module_enabled' => true,
        ]);

        $channel = TenantWhatsappChannel::factory()->forOrganization($organization)->connected()->create([
            'school_id' => $school->id,
            'campus_key' => $school->public_id,
            'marketing_module_enabled' => true,
        ]);

        WhatsappTemplateBinding::factory()->create([
            'tenant_whatsapp_channel_id' => $channel->id,
            'system_slug' => 'announcement_broadcast',
            'language' => 'en',
            'template_name' => 'announcement_broadcast',
            'status' => WhatsappTemplateBindingStatus::Approved,
            'category' => WhatsappTemplateCategory::Marketing,
        ]);

        return [$organization, $school, $channel];
    }

    /**
     * @return array{0: Organization, 1: School, 2: TenantWhatsappChannel, 3: User}
     */
    private function campusWithOptedInGuardian(): array
    {
        [$organization, $campus, $channel] = $this->connectedCampusChannel();
        $guardian = $this->guardianForCampus($campus, '+919911199988');
        app(RecordGuardianMarketingConsent::class)->recordOptIn($organization, $guardian->phone, 'portal');

        return [$organization, $campus, $channel, $guardian];
    }

    private function guardianForCampus(School $campus, string $phone): User
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $campus->id]);
        $guardian = User::factory()->create(['phone' => $phone]);
        $this->assertInstanceOf(User::class, $guardian);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        $learner = $enrollment->user;
        $this->assertInstanceOf(User::class, $learner);
        app(ChangeGuardianLink::class)->link($guardian, $learner, $this->memberOf($campus));

        return $guardian;
    }
}
