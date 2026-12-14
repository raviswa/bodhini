<?php

namespace Tests\Feature;

use App\Actions\Organization\GrantOrganizationMembership;
use App\Enums\WhatsappChannelStatus;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\TenantWhatsappChannelResolver;
use App\Traits\FeatureTestTrait;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class Autom8ChannelPhase1Test extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_organization_and_campus_receive_public_ulids(): void
    {
        $organization = Organization::factory()->create();
        $school = School::factory()->create(['organization_id' => $organization->id]);

        $this->assertMatchesRegularExpression('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/', $organization->public_id);
        $this->assertMatchesRegularExpression('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/', $school->public_id);
    }

    public function test_channel_encrypts_api_key_and_webhook_secret_at_rest(): void
    {
        $channel = TenantWhatsappChannel::factory()->connected()->create();
        $plainKey = $channel->api_key;
        $plainSecret = $channel->webhook_secret_primary;

        $raw = TenantWhatsappChannel::query()->findOrFail($channel->id);

        $this->assertNotSame($plainKey, $raw->getAttributes()['api_key']);
        $this->assertNotSame($plainSecret, $raw->getAttributes()['webhook_secret_primary']);

        $channel->refresh();

        $this->assertSame($plainKey, $channel->api_key);
        $this->assertSame($plainSecret, $channel->webhook_secret_primary);
    }

    public function test_resolver_prefers_connected_campus_channel_then_org_default(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $resolver = app(TenantWhatsappChannelResolver::class);

        $orgChannel = TenantWhatsappChannel::factory()
            ->forOrganization($organization)
            ->connected()
            ->create(['campus_key' => TenantWhatsappChannel::ORG_CAMPUS_KEY]);

        $campusChannel = TenantWhatsappChannel::factory()
            ->forOrganization($organization)
            ->connected()
            ->create([
                'school_id' => $campus->id,
                'campus_key' => TenantWhatsappChannel::campusKeyForSchool($campus),
            ]);

        $this->assertTrue($resolver->forCampus($organization, $campus)?->is($campusChannel));
        $this->assertTrue($resolver->organizationDefault($organization)?->is($orgChannel));
    }

    public function test_resolver_falls_back_when_campus_channel_is_not_sendable(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $resolver = app(TenantWhatsappChannelResolver::class);

        TenantWhatsappChannel::factory()->forOrganization($organization)->create([
            'school_id' => $campus->id,
            'campus_key' => TenantWhatsappChannel::campusKeyForSchool($campus),
            'status' => WhatsappChannelStatus::Disconnected,
        ]);

        $orgChannel = TenantWhatsappChannel::factory()
            ->forOrganization($organization)
            ->connected()
            ->create(['campus_key' => TenantWhatsappChannel::ORG_CAMPUS_KEY]);

        $this->assertTrue($resolver->forCampus($organization, $campus)?->is($orgChannel));
    }

    public function test_only_org_managers_may_connect_whatsapp_channels(): void
    {
        $organization = Organization::factory()->create();
        $channel = TenantWhatsappChannel::factory()->forOrganization($organization)->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $manager = $this->memberOf($campus, User::factory()->create());
        app(GrantOrganizationMembership::class)->grant($manager, $organization);
        $manager->givePermissionTo('whatsapp connect');

        $outsider = $this->memberOf(School::factory()->create());

        $this->assertTrue(Gate::forUser($manager)->allows('connect', $channel));
        $this->assertFalse(Gate::forUser($outsider)->allows('connect', $channel));
    }

    public function test_enforces_unique_organization_and_campus_key(): void
    {
        $organization = Organization::factory()->create();

        TenantWhatsappChannel::factory()->forOrganization($organization)->create([
            'campus_key' => TenantWhatsappChannel::ORG_CAMPUS_KEY,
        ]);

        $this->expectException(QueryException::class);

        TenantWhatsappChannel::factory()->forOrganization($organization)->create([
            'campus_key' => TenantWhatsappChannel::ORG_CAMPUS_KEY,
        ]);
    }
}
