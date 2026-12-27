<?php

namespace Tests\Feature;

use App\Actions\Autom8\SendOrganizationMarketingBroadcast;
use App\Actions\Autom8\SubmitWhatsappMarketingTemplate;
use App\Actions\Autom8\SyncWhatsappMarketingTemplate;
use App\Contracts\Autom8\Autom8Client;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\WhatsappTemplateBindingStatus;
use App\Enums\WhatsappTemplateCategory;
use App\Exceptions\InvalidValueException;
use App\Livewire\OrganizationMarketingDesk;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\WhatsappTemplateBinding;
use App\Services\Autom8\FakeAutom8Client;
use App\Services\Autom8\FakeAutom8PartnerClient;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrganizationMarketingTemplateTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_staff_can_submit_and_refresh_the_marketing_template(): void
    {
        [$organization, $campus, $channel] = $this->connectedCampusChannel();
        $this->platform_admin($campus);

        Livewire::test(OrganizationMarketingDesk::class, ['organization' => $organization])
            ->assertSee('Submit marketing template')
            ->call('submitMarketingTemplate')
            ->assertHasNoErrors()
            ->assertSee('pending');

        $binding = WhatsappTemplateBinding::query()
            ->where('tenant_whatsapp_channel_id', $channel->id)
            ->where('system_slug', 'announcement_broadcast')
            ->firstOrFail();

        $this->assertSame(WhatsappTemplateBindingStatus::Pending, $binding->status);
        $this->assertSame(WhatsappTemplateCategory::Marketing, $binding->category);

        $fake = app(Autom8PartnerClient::class);
        $this->assertInstanceOf(FakeAutom8PartnerClient::class, $fake);
        $fake->announcementTemplates[$organization->public_id] = [
            'name' => 'announcement_broadcast',
            'language' => 'en',
            'status' => 'approved',
            'category' => 'marketing',
            'rejected_reason' => null,
        ];

        Livewire::test(OrganizationMarketingDesk::class, ['organization' => $organization])
            ->call('refreshMarketingTemplate')
            ->assertHasNoErrors();

        $binding->refresh();
        $this->assertSame(WhatsappTemplateBindingStatus::Approved, $binding->status);

        $client = app(Autom8Client::class);
        $this->assertInstanceOf(FakeAutom8Client::class, $client);
        $this->assertSame('announcement_broadcast', $client->templateBindings[0]['slug'] ?? null);
        $this->assertSame($campus->id, $channel->school_id);
    }

    public function test_a_campaign_cannot_send_before_the_marketing_template_is_approved(): void
    {
        $this->travelTo(now()->timezone('Asia/Kolkata')->setTime(10, 0));

        [$organization, $campus, $channel] = $this->connectedCampusChannel();

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Submit and wait for Meta to approve the announcement marketing template');

        app(SendOrganizationMarketingBroadcast::class)->send(
            $organization,
            $channel,
            $campus,
            'Staff check',
            'Please confirm this staff-only campaign.',
        );
    }

    public function test_submit_records_the_pending_template_without_binding_it_for_send(): void
    {
        [$organization, , $channel] = $this->connectedCampusChannel();

        app(SubmitWhatsappMarketingTemplate::class)->submit($organization, $channel);
        $binding = app(SyncWhatsappMarketingTemplate::class)->sync($organization, $channel);

        $this->assertSame(WhatsappTemplateBindingStatus::Pending, $binding->status);

        $client = app(Autom8Client::class);
        $this->assertInstanceOf(FakeAutom8Client::class, $client);
        $this->assertSame([], $client->templateBindings);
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

        return [$organization, $school, $channel];
    }
}
