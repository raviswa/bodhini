<?php

namespace Tests\Feature;

use App\Actions\Finance\RecordStudentFeePayment;
use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\ParentApi\PatchChildContactDetails;
use App\Actions\Portal\ApplyPortalCorrection;
use App\Actions\Portal\SubmitChildCorrectionRequest;
use App\Enums\PortalRequestStatus;
use App\Enums\PortalRequestType;
use App\Exceptions\InvalidValueException;
use App\Models\Organization;
use App\Models\StudentFeeReceipt;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8PartnerRequestSigner;
use App\Services\ParentApi\ParentDeepLinkIssuer;
use App\Traits\FeatureTestTrait;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ParentWhatsappDeepLinksTest extends TestCase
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
     * @return array{0: TenantWhatsappChannel, 1: User, 2: StudentRecord}
     */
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

    /**
     * @param  array<string, mixed>  $payload
     */
    private function signedJson(string $method, string $path, array $payload, TenantWhatsappChannel $channel, array $extraHeaders = []): TestResponse
    {
        $body = $payload === [] ? '' : json_encode($payload, JSON_THROW_ON_ERROR);
        $signed = app(Autom8PartnerRequestSigner::class)->sign($method, $path, $body, (string) Str::ulid());

        $server = [];
        foreach (array_merge($signed['headers'], [
            'X-Autom8-Channel-Id' => (string) $channel->autom8_channel_id,
        ], $extraHeaders) as $name => $value) {
            $server['HTTP_'.str_replace('-', '_', strtoupper($name))] = $value;
        }
        $server['HTTP_ACCEPT'] = 'application/json';
        if ($body !== '') {
            $server['CONTENT_TYPE'] = 'application/json';
        }

        return $this->call($method, $path, [], [], [], $server, $body === '' ? null : $body);
    }

    public function test_receipt_deep_link_requires_valid_signature_and_guardian_link(): void
    {
        [, $guardian, $enrollment] = $this->channelWithGuardianChild();
        $staff = $this->memberOf($this->workingSchool());

        app(RecordStudentFeePayment::class)->record(
            $enrollment,
            50_000,
            'UPI',
            'UTR-DEEP-1',
            Carbon::parse('2026-05-10'),
            $staff,
        );

        $receipt = StudentFeeReceipt::query()->where('student_record_id', $enrollment->id)->firstOrFail();
        $url = app(ParentDeepLinkIssuer::class)->receiptPdfUrl($guardian, $receipt);

        $this->assertStringContainsString('signature=', $url);
        $this->get($url)->assertOk();

        $this->get(route('parent.links.receipt-pdf', [
            'receipt' => $receipt->public_id,
            'guardian' => $guardian->id,
        ]))->assertForbidden();
    }

    public function test_limited_patch_rejects_name_and_allows_address(): void
    {
        [, $guardian, $enrollment] = $this->channelWithGuardianChild();
        $patch = app(PatchChildContactDetails::class);

        try {
            $patch->patch($guardian, $enrollment, ['name' => 'Hacker']);
            $this->fail('Expected InvalidValueException');
        } catch (InvalidValueException $exception) {
            $this->assertStringContainsString('name', $exception->getMessage());
        }

        $patch->patch($guardian, $enrollment, [
            'address' => '12 Oak Street',
            'alternate_phone' => '+919900011122',
        ]);

        $enrollment->user->refresh();
        $this->assertSame('12 Oak Street', $enrollment->user->address);
        $this->assertSame('+919900011122', $enrollment->user->alternate_phone);
    }

    public function test_correction_request_apply_updates_learner(): void
    {
        [, $guardian, $enrollment] = $this->channelWithGuardianChild();

        $request = app(SubmitChildCorrectionRequest::class)->submit($guardian, $enrollment, [
            'name' => 'Corrected Name',
            'address' => '99 New Road',
        ]);

        $this->assertSame(PortalRequestType::Correction, $request->type);
        $this->assertSame(PortalRequestStatus::Submitted, $request->status);

        $this->authorized_user(['read portal request', 'answer portal request']);
        app(ApplyPortalCorrection::class)->apply($request, auth()->user());

        $enrollment->user->refresh();
        $this->assertSame('Corrected Name', $enrollment->user->name);
        $this->assertSame('99 New Road', $enrollment->user->address);
        $this->assertSame(PortalRequestStatus::Answered, $request->refresh()->status);
    }

    public function test_autom8_patch_rejects_forbidden_fields_with_verification(): void
    {
        [$channel, $guardian, $enrollment] = $this->channelWithGuardianChild();

        $tokenResponse = $this->signedJson('POST', '/api/v1/autom8/verification', [
            'phone' => $guardian->phone,
            'child_id' => $enrollment->public_id,
            'method' => 'otp',
            'code' => config('autom8.testing_lookup_code'),
        ], $channel);

        $tokenResponse->assertOk();
        $token = $tokenResponse->json('verification_token');

        $this->signedJson('PATCH', '/api/v1/autom8/children/'.$enrollment->public_id.'/details', [
            'guardian_phone' => $guardian->phone,
            'name' => 'Nope',
        ], $channel, [
            'X-Autom8-Verification' => $token,
        ])->assertUnprocessable();

        $this->signedJson('PATCH', '/api/v1/autom8/children/'.$enrollment->public_id.'/details', [
            'guardian_phone' => $guardian->phone,
            'city' => 'Chennai',
        ], $channel, [
            'X-Autom8-Verification' => $token,
        ])->assertOk()->assertJsonPath('updated.0', 'city');

        $this->assertSame('Chennai', $enrollment->user->refresh()->city);
    }

    public function test_autom8_edit_link_returns_signed_url(): void
    {
        [$channel, $guardian, $enrollment] = $this->channelWithGuardianChild();

        $tokenResponse = $this->signedJson('POST', '/api/v1/autom8/verification', [
            'phone' => $guardian->phone,
            'child_id' => $enrollment->public_id,
            'method' => 'otp',
            'code' => config('autom8.testing_lookup_code'),
        ], $channel);

        $token = $tokenResponse->json('verification_token');

        $this->signedJson('POST', '/api/v1/autom8/children/'.$enrollment->public_id.'/edit-link', [
            'phone' => $guardian->phone,
        ], $channel, [
            'X-Autom8-Verification' => $token,
        ])
            ->assertOk()
            ->assertJsonStructure(['edit_url', 'expires_in']);
    }
}
