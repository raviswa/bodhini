<?php

namespace Tests\Feature;

use App\Actions\Attendance\SaveAttendanceSetting;
use App\Actions\Identity\ChangeGuardianLink;
use App\Enums\AuditAction;
use App\Enums\ParentMenuCapability;
use App\Enums\PickupVerificationMode;
use App\Models\AuditEvent;
use App\Models\AuthorisedPickup;
use App\Models\Organization;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\Autom8PartnerRequestSigner;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentPickupManagementTest extends TestCase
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
    private function guardianWithChild(PickupVerificationMode $mode): array
    {
        $school = $this->workingSchool();
        $staff = $this->memberOf($school);

        app(SaveAttendanceSetting::class)->saveCampusDefault($school, [
            'mode' => 'in_out',
            'pickup_verification' => $mode->value,
        ], $staff);

        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $guardian = User::factory()->create(['phone' => '+919888877766']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $staff);

        return [$guardian, $enrollment];
    }

    private function pickupFor(StudentRecord $enrollment, string $name = 'Aunt Meera'): AuthorisedPickup
    {
        return AuthorisedPickup::query()->create([
            'school_id' => $enrollment->school_id,
            'student_record_id' => $enrollment->id,
            'name' => $name,
            'phone' => '+919000000001',
            'relationship' => 'Aunt',
        ]);
    }

    public function test_pickups_are_not_found_when_verification_is_off(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(PickupVerificationMode::Off);
        Sanctum::actingAs($guardian, ['parent-api']);

        $base = '/api/v1/children/'.$enrollment->id.'/pickups';

        $this->getJson($base)->assertNotFound();
        $this->postJson($base, ['name' => 'Aunt Meera'])->assertNotFound();
        $this->assertDatabaseCount('authorised_pickups', 0);
    }

    public function test_guardian_can_manage_pickups_when_verification_warns_or_blocks(): void
    {
        foreach ([PickupVerificationMode::Warn, PickupVerificationMode::Block] as $mode) {
            [$guardian, $enrollment] = $this->guardianWithChild($mode);
            $guardian->update(['phone' => '+9198'.random_int(10000000, 99999999)]);
            Sanctum::actingAs($guardian, ['parent-api']);

            $base = '/api/v1/children/'.$enrollment->id.'/pickups';

            $created = $this->postJson($base, [
                'name' => 'Aunt Meera',
                'phone' => '+919000000001',
                'relationship' => 'Aunt',
            ])->assertCreated()->assertJsonPath('data.name', 'Aunt Meera');

            $pickupId = $created->json('data.id');

            $this->getJson($base)
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.relationship', 'Aunt');

            $this->putJson($base.'/'.$pickupId, ['name' => 'Aunt Meera S', 'relationship' => 'Aunt'])
                ->assertOk()
                ->assertJsonPath('data.name', 'Aunt Meera S');

            $this->deleteJson($base.'/'.$pickupId)->assertNoContent();
            $this->getJson($base)->assertOk()->assertJsonCount(0, 'data');
        }

        $this->assertGreaterThanOrEqual(2, AuditEvent::query()->where('action', AuditAction::AuthorisedPickupChanged)->count());
    }

    public function test_create_requires_a_name(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(PickupVerificationMode::Warn);
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->postJson('/api/v1/children/'.$enrollment->id.'/pickups', ['phone' => '123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_stranger_cannot_read_or_change_another_familys_pickups(): void
    {
        [, $enrollment] = $this->guardianWithChild(PickupVerificationMode::Block);
        $pickup = $this->pickupFor($enrollment);

        $stranger = User::factory()->create(['phone' => '+919900011122']);
        $stranger->assignRole('parent');
        $stranger->parentRecord()->create(['user_id' => $stranger->id]);
        Sanctum::actingAs($stranger, ['parent-api']);

        $base = '/api/v1/children/'.$enrollment->id.'/pickups';

        $this->getJson($base)->assertNotFound();
        $this->postJson($base, ['name' => 'Intruder'])->assertNotFound();
        $this->putJson($base.'/'.$pickup->id, ['name' => 'Intruder'])->assertNotFound();
        $this->deleteJson($base.'/'.$pickup->id)->assertNotFound();

        $this->assertDatabaseHas('authorised_pickups', ['id' => $pickup->id, 'name' => 'Aunt Meera']);
    }

    public function test_guardian_cannot_touch_a_pickup_of_another_child(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(PickupVerificationMode::Warn);
        $other = StudentRecord::factory()->create(['school_id' => $enrollment->school_id]);
        $foreign = $this->pickupFor($other, 'Other family');
        Sanctum::actingAs($guardian, ['parent-api']);

        $base = '/api/v1/children/'.$enrollment->id.'/pickups/'.$foreign->id;

        $this->putJson($base, ['name' => 'Hijack'])->assertNotFound();
        $this->deleteJson($base)->assertNotFound();
        $this->assertDatabaseHas('authorised_pickups', ['id' => $foreign->id, 'name' => 'Other family']);
    }

    public function test_autom8_pickups_need_step_up_and_respect_the_campus_setting(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(PickupVerificationMode::Warn);
        $channel = $this->channelFor($enrollment);
        $this->pickupFor($enrollment);

        $path = '/api/v1/autom8/children/'.$enrollment->public_id.'/pickups';

        $this->signedRequest('GET', $path, $channel)
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'verification_required');

        $token = app(Autom8LookupVerification::class)->issueToken($enrollment, 'otp', $guardian->phone)['verification_token'];
        $headers = ['X-Autom8-Verification' => $token];

        $this->signedRequest('GET', $path, $channel, [], $headers)
            ->assertOk()
            ->assertJsonPath('pickups.0.name', 'Aunt Meera');

        $this->signedRequest('POST', $path, $channel, [
            'guardian_phone' => $guardian->phone,
            'name' => 'Uncle Raj',
            'relationship' => 'Uncle',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('pickup.name', 'Uncle Raj');

        $this->assertDatabaseHas('authorised_pickups', [
            'student_record_id' => $enrollment->id,
            'name' => 'Uncle Raj',
        ]);

        $stranger = User::factory()->create(['phone' => '+919900011122']);
        $stranger->assignRole('parent');
        $stranger->parentRecord()->create(['user_id' => $stranger->id]);

        $this->signedRequest('POST', $path, $channel, [
            'guardian_phone' => $stranger->phone,
            'name' => 'Intruder',
        ], $headers)->assertNotFound();

        app(SaveAttendanceSetting::class)->saveCampusDefault($enrollment->school, [
            'mode' => 'in_out',
            'pickup_verification' => PickupVerificationMode::Off->value,
        ], $this->memberOf($enrollment->school));

        $this->signedRequest('GET', $path, $channel, [], $headers)->assertNotFound();
    }

    public function test_menu_lists_manage_pickups_only_when_campus_checks_pickups(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild(PickupVerificationMode::Warn);
        $channel = $this->channelFor($enrollment);
        $path = '/api/v1/autom8/guardians?phone='.rawurlencode($guardian->phone);

        $this->signedRequest('GET', $path, $channel)
            ->assertOk()
            ->assertJsonFragment([ParentMenuCapability::ManagePickups->value])
            ->assertJsonFragment([ParentMenuCapability::ReferFriend->value]);

        app(SaveAttendanceSetting::class)->saveCampusDefault($enrollment->school, [
            'mode' => 'in_out',
            'pickup_verification' => PickupVerificationMode::Off->value,
        ], $this->memberOf($enrollment->school));

        $menu = $this->signedRequest('GET', $path, $channel)->assertOk()->json('children.0.menu_capabilities');

        $this->assertNotContains(ParentMenuCapability::ManagePickups->value, $menu);
        $this->assertContains(ParentMenuCapability::ReferFriend->value, $menu);
    }

    private function channelFor(StudentRecord $enrollment): TenantWhatsappChannel
    {
        $school = $enrollment->school;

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
     * @param  array<string, string>  $extraHeaders
     */
    private function signedRequest(string $method, string $path, TenantWhatsappChannel $channel, array $payload = [], array $extraHeaders = []): TestResponse
    {
        $body = $payload === [] ? '' : json_encode($payload, JSON_THROW_ON_ERROR);
        $signed = app(Autom8PartnerRequestSigner::class)->sign($method, $path, $body, (string) Str::ulid());

        $server = [];

        foreach (array_merge($signed['headers'], ['X-Autom8-Channel-Id' => (string) $channel->autom8_channel_id], $extraHeaders) as $name => $value) {
            $server['HTTP_'.str_replace('-', '_', strtoupper($name))] = $value;
        }

        $server['HTTP_ACCEPT'] = 'application/json';

        if ($body !== '') {
            $server['CONTENT_TYPE'] = 'application/json';
        }

        return $this->call($method, $path, [], [], [], $server, $body === '' ? null : $body);
    }
}
