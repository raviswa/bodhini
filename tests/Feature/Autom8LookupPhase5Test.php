<?php

namespace Tests\Feature;

use App\Actions\Identity\ChangeGuardianLink;
use App\Models\Organization;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8PartnerRequestSigner;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class Autom8LookupPhase5Test extends TestCase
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
     * @param  array<string, string>  $extraHeaders
     */
    private function signedGet(string $pathAndQuery, TenantWhatsappChannel $channel, array $extraHeaders = []): TestResponse
    {
        $signed = app(Autom8PartnerRequestSigner::class)->sign('GET', $pathAndQuery, '', (string) Str::ulid());

        $server = $this->partnerServerHeaders($signed['headers'], $channel, $extraHeaders);

        return $this->call('GET', $pathAndQuery, [], [], [], $server);
    }

    /**
     * @param  array<string, string>  $signedHeaders
     * @param  array<string, string>  $extraHeaders
     * @return array<string, string>
     */
    private function partnerServerHeaders(array $signedHeaders, TenantWhatsappChannel $channel, array $extraHeaders = []): array
    {
        $server = [];

        foreach (array_merge($signedHeaders, [
            'X-Autom8-Channel-Id' => (string) $channel->autom8_channel_id,
        ], $extraHeaders) as $name => $value) {
            $server['HTTP_'.str_replace('-', '_', strtoupper($name))] = $value;
        }

        $server['HTTP_ACCEPT'] = 'application/json';

        return $server;
    }

    private function channelWithGuardianChild(): array
    {
        $school = $this->workingSchool();
        $organization = $school->organization ?? Organization::factory()->create();
        if ($school->organization_id === null) {
            $school->update(['organization_id' => $organization->id]);
        }

        $channel = TenantWhatsappChannel::factory()->forOrganization($organization)->connected()->create([
            'school_id' => $school->id,
            'campus_key' => $school->public_id,
            'autom8_channel_id' => (string) Str::ulid(),
        ]);

        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $guardian = User::factory()->create(['phone' => '+919876543210']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $this->memberOf($school));

        return [$channel, $guardian, $enrollment];
    }

    public function test_guardian_lookup_returns_children_for_signed_request(): void
    {
        [$channel, $guardian, $enrollment] = $this->channelWithGuardianChild();

        $path = '/api/v1/autom8/guardians?phone='.rawurlencode($guardian->phone);

        $this->signedGet($path, $channel)
            ->assertOk()
            ->assertJsonPath('phone', $guardian->phone)
            ->assertJsonPath('children.0.child_id', $enrollment->public_id)
            ->assertJsonPath('children.0.menu_capabilities.0', 'fees_and_receipts')
            ->assertJsonPath('status', 'matched')
            ->assertJsonPath('audience', 'parent')
            ->assertJsonFragment(['edit_child_details']);
    }

    public function test_unknown_phone_returns_prospect_capabilities(): void
    {
        [$channel] = $this->channelWithGuardianChild();

        $path = '/api/v1/autom8/guardians?phone='.rawurlencode('+919800000000');

        $this->signedGet($path, $channel)
            ->assertOk()
            ->assertJsonPath('status', 'unknown')
            ->assertJsonPath('audience', 'outsider')
            ->assertJsonPath('children', [])
            ->assertJsonPath('capabilities.0', 'tour_booking');

        $this->assertStringContainsString(
            '/schools/'.$this->workingSchool()->public_id.'/enquiry',
            (string) $this->signedGet($path, $channel)->json('form_urls.enquiry'),
        );
    }

    public function test_fees_lookup_requires_verification_token(): void
    {
        [$channel, , $enrollment] = $this->channelWithGuardianChild();

        $path = '/api/v1/autom8/children/'.$enrollment->public_id.'/fees';

        $this->signedGet($path, $channel)
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'verification_required');
    }

    public function test_verification_then_fees_lookup_succeeds(): void
    {
        [$channel, $guardian, $enrollment] = $this->channelWithGuardianChild();

        $tokenResponse = $this->signedJsonPost('/api/v1/autom8/verification', [
            'phone' => $guardian->phone,
            'child_id' => $enrollment->public_id,
            'method' => 'otp',
            'code' => config('autom8.testing_lookup_code'),
        ], $channel);

        $tokenResponse->assertOk()->assertJsonStructure(['verification_token', 'expires_at', 'level']);

        $feesPath = '/api/v1/autom8/children/'.$enrollment->public_id.'/fees';

        $this->signedGet($feesPath, $channel, [
            'X-Autom8-Verification' => $tokenResponse->json('verification_token'),
        ])
            ->assertOk()
            ->assertJsonPath('child_id', $enrollment->public_id)
            ->assertJsonPath('currency', 'INR');
    }

    public function test_verification_rejects_phone_not_linked_to_child(): void
    {
        [$channel, , $enrollment] = $this->channelWithGuardianChild();

        $stranger = User::factory()->create(['phone' => '+919900011122']);
        $stranger->assignRole('parent');
        $stranger->parentRecord()->create(['user_id' => $stranger->id]);

        $this->signedJsonPost('/api/v1/autom8/verification', [
            'phone' => $stranger->phone,
            'child_id' => $enrollment->public_id,
            'method' => 'otp',
            'code' => config('autom8.testing_lookup_code'),
        ], $channel)
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'verification_required');
    }

    public function test_verification_challenge_requires_guardian_link(): void
    {
        [$channel, $guardian, $enrollment] = $this->channelWithGuardianChild();

        $this->signedJsonPost('/api/v1/autom8/verification/challenge', [
            'phone' => $guardian->phone,
            'child_id' => $enrollment->public_id,
        ], $channel)
            ->assertOk()
            ->assertJsonStructure(['expires_in']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function signedJsonPost(string $path, array $payload, TenantWhatsappChannel $channel): TestResponse
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signed = app(Autom8PartnerRequestSigner::class)->sign('POST', $path, $body, (string) Str::ulid());

        return $this->call(
            'POST',
            $path,
            [],
            [],
            [],
            array_merge($this->partnerServerHeaders($signed['headers'], $channel), [
                'CONTENT_TYPE' => 'application/json',
            ]),
            $body,
        );
    }
}
