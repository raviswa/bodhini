<?php

namespace Tests\Feature;

use App\Actions\Autom8\BeginAutom8WhatsappConnect;
use App\Actions\Organization\GrantOrganizationMembership;
use App\Enums\WhatsappChannelStatus;
use App\Livewire\OrganizationWhatsappConnect;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8PartnerRequestSigner;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class Autom8ConnectPhase2Test extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_connect_wizard_claims_credentials_after_signed_callback(): void
    {
        config([
            'autom8.verify_public_keys' => [
                'bodhini-contract-fixture-1' => 'a4c0c6f1b0cf5551fa3be106f8fde28bd4179361ddb10744f76cf77ef66f1ee9',
            ],
            'autom8.partner_key_id' => 'bodhini-contract-fixture-1',
            'autom8.partner_private_key_seed_hex' => '5f9d0afb731429c1495b480b04e425a6ab35d03f5e545c90ed53f59e23a2bebf',
        ]);

        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $manager = $this->memberOf($campus, User::factory()->create());
        app(GrantOrganizationMembership::class)->grant($manager, $organization);
        $manager->givePermissionTo(['whatsapp connect', 'read whatsapp channels']);

        $session = app(BeginAutom8WhatsappConnect::class)->beginOrgDefault($organization, $manager);

        $callbackBody = json_encode([
            'state' => $session->state,
            'workspace_id' => (string) Str::ulid(),
            'channel_id' => (string) Str::ulid(),
        ], JSON_THROW_ON_ERROR);

        $path = '/api/v1/autom8/partner/connect-completed';
        $signed = app(Autom8PartnerRequestSigner::class)->sign('POST', $path, $callbackBody);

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
            content: $callbackBody,
        )->assertOk();

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->set('active_connect_session_id', $session->id)
            ->call('claimCredentials')
            ->assertHasNoErrors();

        $channel = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->where('campus_key', TenantWhatsappChannel::ORG_CAMPUS_KEY)
            ->firstOrFail();

        $this->assertSame(WhatsappChannelStatus::Connected, $channel->status);
        $this->assertNotNull($channel->api_key);
        $this->assertNotNull($channel->webhook_secret_primary);
    }

    public function test_whatsapp_settings_page_requires_org_access(): void
    {
        $organization = Organization::factory()->create();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->get(route('organizations.whatsapp', $organization))
            ->assertForbidden();
    }
}
