<?php

namespace Tests\Feature;

use App\Actions\Finance\PostStudentFeeLedgerEntry;
use App\Actions\Identity\ChangeGuardianLink;
use App\Enums\ParentMenuCapability;
use App\Enums\StudentFeeLedgerEntryType;
use App\Models\Organization;
use App\Models\StudentHealthRecord;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8PartnerRequestSigner;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class Autom8ParentPaymentsHealthTest extends TestCase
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
    private function channelWithGuardianChild(int $owedPaise = 0): array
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
        $staff = $this->memberOf($school);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $staff);

        if ($owedPaise > 0) {
            app(PostStudentFeeLedgerEntry::class)->post(
                enrollment: $enrollment,
                entryType: StudentFeeLedgerEntryType::Charge,
                amountPaise: $owedPaise,
                description: 'Term fee',
                actor: $staff,
            );
        }

        return [$channel, $guardian, $enrollment];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $extraHeaders
     */
    private function signedCall(string $method, string $path, array $payload, TenantWhatsappChannel $channel, array $extraHeaders = []): TestResponse
    {
        $body = $payload === [] ? '' : json_encode($payload, JSON_THROW_ON_ERROR);
        $signed = app(Autom8PartnerRequestSigner::class)->sign($method, $path, $body, (string) Str::ulid());

        $server = [];
        foreach (array_merge($signed['headers'], ['X-Autom8-Channel-Id' => (string) $channel->autom8_channel_id], $extraHeaders) as $name => $value) {
            $server['HTTP_'.str_replace('-', '_', strtoupper($name))] = $value;
        }
        $server['HTTP_ACCEPT'] = 'application/json';
        $server['CONTENT_TYPE'] = 'application/json';

        return $this->call($method, $path, [], [], [], $server, $body);
    }

    private function verificationToken(TenantWhatsappChannel $channel, User $guardian, StudentRecord $enrollment): string
    {
        return (string) $this->signedCall('POST', '/api/v1/autom8/verification', [
            'phone' => $guardian->phone,
            'child_id' => $enrollment->public_id,
            'method' => 'otp',
            'code' => config('autom8.testing_lookup_code'),
        ], $channel)->assertOk()->json('verification_token');
    }

    public function test_fees_lookup_includes_pay_hint_when_balance_is_due(): void
    {
        [$channel, $guardian, $enrollment] = $this->channelWithGuardianChild(75_000);
        $token = $this->verificationToken($channel, $guardian, $enrollment);

        $this->signedCall('GET', '/api/v1/autom8/children/'.$enrollment->public_id.'/fees', [], $channel, [
            'X-Autom8-Verification' => $token,
        ])
            ->assertOk()
            ->assertJsonPath('balance', '750')
            ->assertJsonPath('pwa_pay_path', '/v1/app#pay='.$enrollment->public_id)
            ->assertJsonStructure(['pay_instructions']);
    }

    public function test_fees_lookup_omits_pay_hint_when_nothing_is_due(): void
    {
        [$channel, $guardian, $enrollment] = $this->channelWithGuardianChild();
        $token = $this->verificationToken($channel, $guardian, $enrollment);

        $this->signedCall('GET', '/api/v1/autom8/children/'.$enrollment->public_id.'/fees', [], $channel, [
            'X-Autom8-Verification' => $token,
        ])
            ->assertOk()
            ->assertJsonMissingPath('pay_instructions')
            ->assertJsonMissingPath('pwa_pay_path');
    }

    public function test_health_patch_requires_verification(): void
    {
        [$channel, $guardian, $enrollment] = $this->channelWithGuardianChild();

        $this->signedCall('PATCH', '/api/v1/autom8/children/'.$enrollment->public_id.'/health', [
            'guardian_phone' => $guardian->phone,
            'allergies' => 'Dust',
        ], $channel)
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'verification_required');
    }

    public function test_health_patch_updates_whitelisted_fields(): void
    {
        [$channel, $guardian, $enrollment] = $this->channelWithGuardianChild();
        $token = $this->verificationToken($channel, $guardian, $enrollment);

        $this->signedCall('PATCH', '/api/v1/autom8/children/'.$enrollment->public_id.'/health', [
            'guardian_phone' => $guardian->phone,
            'allergies' => 'Dust',
            'blood_group' => 'B+',
        ], $channel, ['X-Autom8-Verification' => $token])
            ->assertOk()
            ->assertJsonPath('updated', ['blood_group', 'allergies']);

        $record = StudentHealthRecord::query()->where('student_record_id', $enrollment->id)->firstOrFail();

        $this->assertSame('Dust', $record->allergies);
        $this->assertSame('B+', $record->blood_group);
    }

    public function test_health_patch_rejects_notes(): void
    {
        [$channel, $guardian, $enrollment] = $this->channelWithGuardianChild();
        $token = $this->verificationToken($channel, $guardian, $enrollment);

        $this->signedCall('PATCH', '/api/v1/autom8/children/'.$enrollment->public_id.'/health', [
            'guardian_phone' => $guardian->phone,
            'notes' => 'Hacked',
        ], $channel, ['X-Autom8-Verification' => $token])
            ->assertUnprocessable();

        $this->assertSame(0, StudentHealthRecord::query()->where('student_record_id', $enrollment->id)->count());
    }

    public function test_menu_capability_enum_has_fees_and_receipts_and_update_health(): void
    {
        $this->assertSame('fees_and_receipts', ParentMenuCapability::FeesAndReceipts->value);
        $this->assertSame('update_health', ParentMenuCapability::UpdateHealth->value);
    }
}
