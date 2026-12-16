<?php

namespace Tests\Feature;

use App\Actions\Identity\ChangeGuardianLink;
use App\Enums\AdmissionEnquirySource;
use App\Enums\AuditAction;
use App\Models\AdmissionEnquiry;
use App\Models\AuditEvent;
use App\Models\Organization;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8PartnerRequestSigner;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentReferralTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'autom8.verify_public_keys' => [
                'bodhini-contract-fixture-1' => 'a4c0c6f1b0cf5551fa3be106f8fde28bd4179361ddb10744f76cf77ef66f1ee9',
            ],
            'autom8.partner_key_id' => 'bodhini-contract-fixture-1',
            'autom8.partner_private_key_seed_hex' => '5f9d0afb731429c1495b480b04e425a6ab35d03f5e545c90ed53f59e23a2bebf',
        ]);
    }

    /**
     * @return array{0: User, 1: StudentRecord}
     */
    private function guardianWithChild(): array
    {
        $school = $this->workingSchool();
        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $guardian = User::factory()->create(['phone' => '+919888877766']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $this->memberOf($school));

        return [$guardian, $enrollment];
    }

    public function test_guardian_referral_creates_an_enquiry_with_source_referral(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->postJson('/api/v1/referrals', [
            'enrollment_id' => $enrollment->id,
            'contact_name' => 'Priya Nair',
            'contact_phone' => '9876501234',
            'child_name' => 'Anika',
        ])->assertCreated()->assertJsonPath('data.already_open', false);

        $enquiry = AdmissionEnquiry::query()->where('school_id', $enrollment->school_id)->sole();

        $this->assertSame(AdmissionEnquirySource::Referral, $enquiry->source);
        $this->assertSame('Priya Nair', $enquiry->contact_name);
        $this->assertSame('+919876501234', $enquiry->contact_phone);
        $this->assertSame('Anika', $enquiry->child_name);
        $this->assertStringContainsString('guardian #'.$guardian->id, (string) $enquiry->notes);
        $this->assertStringContainsString($guardian->phone, (string) $enquiry->notes);
        $this->assertSame(1, AuditEvent::query()->where('action', AuditAction::ParentReferralRecorded)->count());
    }

    public function test_school_id_can_pick_the_campus_and_a_repeat_reuses_the_open_enquiry(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        Sanctum::actingAs($guardian, ['parent-api']);

        $payload = ['school_id' => $enrollment->school_id, 'contact_name' => 'Priya Nair', 'contact_phone' => '+91 98765 01234'];

        $this->postJson('/api/v1/referrals', $payload)->assertCreated();
        $this->postJson('/api/v1/referrals', $payload)->assertOk()->assertJsonPath('data.already_open', true);

        $this->assertSame(1, AdmissionEnquiry::query()->where('school_id', $enrollment->school_id)->count());
    }

    public function test_referral_validates_input_and_campus_access(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->postJson('/api/v1/referrals', ['contact_name' => 'A', 'contact_phone' => '9876501234'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['enrollment_id', 'school_id']);

        $this->postJson('/api/v1/referrals', ['enrollment_id' => $enrollment->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['contact_name', 'contact_phone']);

        $otherSchool = School::factory()->create();

        $this->postJson('/api/v1/referrals', [
            'school_id' => $otherSchool->id,
            'contact_name' => 'Priya',
            'contact_phone' => '9876501234',
        ])->assertNotFound();

        $this->postJson('/api/v1/referrals', [
            'enrollment_id' => $enrollment->id,
            'contact_name' => 'Me',
            'contact_phone' => $guardian->phone,
        ])->assertUnprocessable();

        $this->assertSame(0, AdmissionEnquiry::query()->count());
    }

    public function test_autom8_signed_referral_creates_an_enquiry_for_a_known_guardian(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        $channel = $this->channelFor($enrollment->school);

        $this->signedJsonPost('/api/v1/autom8/referrals', [
            'guardian_phone' => $guardian->phone,
            'contact_name' => 'Priya Nair',
            'contact_phone' => '9876501234',
        ], $channel)->assertCreated()->assertJsonPath('already_open', false);

        $enquiry = AdmissionEnquiry::query()->where('school_id', $enrollment->school_id)->sole();
        $this->assertSame(AdmissionEnquirySource::Referral, $enquiry->source);

        $this->signedJsonPost('/api/v1/autom8/referrals', [
            'guardian_phone' => $guardian->phone,
            'contact_name' => 'Priya Nair',
            'contact_phone' => '+919876501234',
        ], $channel)->assertOk()->assertJsonPath('already_open', true);

        $this->assertSame(1, AdmissionEnquiry::query()->count());
    }

    public function test_autom8_referral_rejects_unsigned_and_unknown_guardians(): void
    {
        [, $enrollment] = $this->guardianWithChild();
        $channel = $this->channelFor($enrollment->school);

        $this->postJson('/api/v1/autom8/referrals', [])->assertUnauthorized();

        $stranger = User::factory()->create(['phone' => '+919900011122']);
        $stranger->assignRole('parent');
        $stranger->parentRecord()->create(['user_id' => $stranger->id]);

        $this->signedJsonPost('/api/v1/autom8/referrals', [
            'guardian_phone' => $stranger->phone,
            'contact_name' => 'Priya Nair',
            'contact_phone' => '9876501234',
        ], $channel)->assertNotFound()->assertJsonPath('error.code', 'guardian_not_found');

        $this->assertSame(0, AdmissionEnquiry::query()->count());
    }

    private function channelFor(School $school): TenantWhatsappChannel
    {
        if ($school->organization_id === null) {
            $school->update(['organization_id' => Organization::factory()->create()->id]);
            $school->refresh();
        }

        return TenantWhatsappChannel::factory()->forOrganization($school->organization)->connected()->create([
            'school_id' => $school->id,
            'campus_key' => $school->public_id,
            'autom8_channel_id' => (string) Str::ulid(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function signedJsonPost(string $path, array $payload, TenantWhatsappChannel $channel): TestResponse
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signed = app(Autom8PartnerRequestSigner::class)->sign('POST', $path, $body, (string) Str::ulid());

        $server = [];

        foreach (array_merge($signed['headers'], ['X-Autom8-Channel-Id' => (string) $channel->autom8_channel_id]) as $name => $value) {
            $server['HTTP_'.str_replace('-', '_', strtoupper($name))] = $value;
        }

        $server['HTTP_ACCEPT'] = 'application/json';
        $server['CONTENT_TYPE'] = 'application/json';

        return $this->call('POST', $path, [], [], [], $server, $body);
    }
}
