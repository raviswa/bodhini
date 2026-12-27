<?php

namespace Tests\Feature;

use App\Actions\Organization\GrantOrganizationMembership;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Livewire\OrganizationWhatsappConnect;
use App\Models\Organization;
use App\Models\School;
use App\Models\User;
use App\Services\Autom8\FakeAutom8PartnerClient;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsappEnquiryQrTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_connected_organization_number_shows_an_enquiry_qr(): void
    {
        [$organization, $manager] = $this->manager();
        $this->connect($organization, [[
            'phone_number_id' => 'phone-org',
            'display_phone_number' => '+91 97896 41413',
            'branch_keys' => ['org'],
        ]]);

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->assertSee('Enquiry QR')
            ->assertSee('Organization default')
            ->assertSee('+91 97896 41413')
            ->assertSee('https://wa.me/919789641413?text=Enquiry', false)
            ->assertSee('Download Enquiry QR')
            ->assertSee('data:image/png;base64,', false);
    }

    public function test_each_campus_waba_number_gets_its_own_enquiry_qr(): void
    {
        $organization = Organization::factory()->create();
        $firstCampus = School::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Valasaravakkam',
        ]);
        $secondCampus = School::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Porur',
        ]);
        $manager = $this->memberOf($firstCampus, User::factory()->create());
        app(GrantOrganizationMembership::class)->grant($manager, $organization);
        school_context()->set($firstCampus, remember: false);
        $manager->givePermissionTo(['whatsapp connect', 'read whatsapp channels']);

        $this->connect($organization, [
            [
                'phone_number_id' => 'phone-campus-one',
                'display_phone_number' => '+91 90000 00011',
                'branch_keys' => [$firstCampus->public_id],
            ],
            [
                'phone_number_id' => 'phone-campus-two',
                'display_phone_number' => '+91 90000 00022',
                'branch_keys' => [$secondCampus->public_id],
            ],
        ]);

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->assertSee('Valasaravakkam')
            ->assertSee('Porur')
            ->assertSee('https://wa.me/919000000011?text=Enquiry', false)
            ->assertSee('https://wa.me/919000000022?text=Enquiry', false);
    }

    public function test_disconnected_school_does_not_offer_an_enquiry_qr(): void
    {
        [$organization, $manager] = $this->manager();

        Livewire::actingAs($manager)
            ->test(OrganizationWhatsappConnect::class, ['organization' => $organization])
            ->assertSee('Enquiry QR')
            ->assertSee('Connect a WhatsApp number to get an Enquiry QR for that number.')
            ->assertDontSee('https://wa.me/', false)
            ->assertDontSee('Download Enquiry QR');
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

    /**
     * @param  list<array{phone_number_id: string, display_phone_number: string, branch_keys: list<string>}>  $phones
     */
    private function connect(Organization $organization, array $phones): void
    {
        $fake = app(Autom8PartnerClient::class);
        $this->assertInstanceOf(FakeAutom8PartnerClient::class, $fake);
        $fake->connections[$organization->public_id] = [
            'external_org_id' => $organization->public_id,
            'state' => 'connected',
            'path' => 'A',
            'messaging_account_id' => 'waba-enquiry',
            'phone_numbers' => $phones,
            'checklist' => [],
            'template_counts' => ['approved' => 0, 'pending' => 0, 'rejected' => 0],
            'test_send_succeeded' => true,
            'webhook_received' => true,
        ];
    }
}
