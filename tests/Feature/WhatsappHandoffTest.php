<?php

namespace Tests\Feature;

use App\Actions\Autom8\ReplyToWhatsappHandoff;
use App\Contracts\Autom8\Autom8Client;
use App\Enums\AuditAction;
use App\Enums\WhatsappHandoffStatus;
use App\Exceptions\InvalidValueException;
use App\Livewire\WhatsappHandoffInbox;
use App\Models\AuditEvent;
use App\Models\Organization;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\WhatsappHandoffRequest;
use App\Services\Autom8\Autom8WebhookSignatureVerifier;
use App\Services\Autom8\FakeAutom8Client;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsappHandoffTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    private function signedWebhookPost(TenantWhatsappChannel $channel, string $body, string $eventId): TestResponse
    {
        $timestamp = (string) time();
        $signature = app(Autom8WebhookSignatureVerifier::class)->sign(
            $timestamp,
            $body,
            (string) $channel->webhook_secret_primary,
        );

        return $this->call(
            'POST',
            '/api/v1/autom8/channels/'.$channel->webhook_channel_uuid.'/events',
            [],
            [],
            [],
            [
                'HTTP_X-Autom8-Timestamp' => $timestamp,
                'HTTP_X-Autom8-Event-Id' => $eventId,
                'HTTP_X-Autom8-Signature' => $signature,
                'CONTENT_TYPE' => 'application/json',
            ],
            $body,
        );
    }

    /**
     * @return array{0: Organization, 1: School, 2: TenantWhatsappChannel}
     */
    private function connectedCampus(): array
    {
        $organization = Organization::factory()->create();
        $school = School::factory()->create(['organization_id' => $organization->id]);
        $channel = TenantWhatsappChannel::factory()->forOrganization($organization)->connected()->create([
            'school_id' => $school->id,
            'campus_key' => $school->public_id,
        ]);

        return [$organization, $school, $channel];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handoffBody(TenantWhatsappChannel $channel, School $school, string $eventId, array $data): string
    {
        return json_encode([
            'schema_version' => '1.0',
            'event' => 'handoff.requested',
            'event_id' => $eventId,
            'occurred_at' => now()->toIso8601String(),
            'workspace_id' => $channel->autom8_workspace_id,
            'channel_id' => $channel->autom8_channel_id,
            'campus_key' => $school->public_id,
            'correlation_id' => (string) Str::ulid(),
            'data' => $data,
        ], JSON_THROW_ON_ERROR);
    }

    public function test_handoff_webhook_persists_one_open_request_even_when_replayed(): void
    {
        [, $school, $channel] = $this->connectedCampus();
        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $eventId = '01ARZ3NDEKTSV4RRFFQ69G5FAA';
        $body = $this->handoffBody($channel, $school, $eventId, [
            'phone' => '+919900000001',
            'reason' => 'ask_for_person',
            'session_id' => 'sess_123',
            'child_id' => $enrollment->public_id,
        ]);

        $this->signedWebhookPost($channel, $body, $eventId)->assertNoContent();
        $this->signedWebhookPost($channel, $body, $eventId)->assertNoContent();

        $this->assertSame(1, WhatsappHandoffRequest::query()->count());
        $this->assertDatabaseHas('whatsapp_handoff_requests', [
            'school_id' => $school->id,
            'organization_id' => $school->organization_id,
            'guardian_phone' => '+919900000001',
            'student_record_id' => $enrollment->id,
            'reason' => 'ask_for_person',
            'autom8_session_id' => 'sess_123',
            'external_event_id' => $eventId,
            'status' => WhatsappHandoffStatus::Open->value,
        ]);
        $this->assertSame(1, AuditEvent::query()->where('action', AuditAction::WhatsappHandoffRecorded)->count());
    }

    public function test_handoff_webhook_ignores_a_child_from_another_campus(): void
    {
        [, $school, $channel] = $this->connectedCampus();
        $stranger = StudentRecord::factory()->create();
        $eventId = '01ARZ3NDEKTSV4RRFFQ69G5FAB';
        $body = $this->handoffBody($channel, $school, $eventId, [
            'phone' => '+919900000002',
            'child_id' => $stranger->public_id,
        ]);

        $this->signedWebhookPost($channel, $body, $eventId)->assertNoContent();

        $this->assertDatabaseHas('whatsapp_handoff_requests', [
            'school_id' => $school->id,
            'student_record_id' => null,
        ]);
    }

    public function test_staff_reply_posts_into_the_session_and_closes_the_request(): void
    {
        [$organization, $school, $channel] = $this->connectedCampus();
        $handoff = WhatsappHandoffRequest::factory()->create([
            'school_id' => $school->id,
            'organization_id' => $organization->id,
            'guardian_phone' => '+919900000003',
            'autom8_session_id' => 'sess_999',
        ]);
        $this->authorized_user(['manage whatsapp handoffs'], $school);
        $staff = auth()->user();

        $closed = app(ReplyToWhatsappHandoff::class)->reply($handoff, '  We will call you today.  ', $staff);

        $this->assertSame(WhatsappHandoffStatus::Closed, $closed->status);
        $this->assertSame('We will call you today.', $closed->staff_reply);
        $this->assertSame($staff->id, $closed->answered_by);
        $this->assertNotNull($closed->answered_at);

        $fake = app(Autom8Client::class);
        $this->assertInstanceOf(FakeAutom8Client::class, $fake);
        $this->assertCount(1, $fake->sessionMessages);
        $this->assertSame('sess_999', $fake->sessionMessages[0]['session_id']);
        $this->assertSame('+919900000003', $fake->sessionMessages[0]['recipient']);
        $this->assertSame($channel->autom8_channel_id, $fake->sessionMessages[0]['channel_id']);
        $this->assertSame(1, AuditEvent::query()->where('action', AuditAction::WhatsappHandoffReplied)->count());
    }

    public function test_a_closed_request_cannot_be_answered_twice(): void
    {
        [$organization, $school] = $this->connectedCampus();
        $handoff = WhatsappHandoffRequest::factory()->closed()->create([
            'school_id' => $school->id,
            'organization_id' => $organization->id,
        ]);
        $this->authorized_user(['manage whatsapp handoffs'], $school);
        $staff = auth()->user();

        try {
            app(ReplyToWhatsappHandoff::class)->reply($handoff, 'Again', $staff);
            $this->fail('A closed request accepted a second reply.');
        } catch (InvalidValueException) {
            $this->assertCount(0, app(Autom8Client::class)->sessionMessages);
        }
    }

    public function test_reply_fails_and_stays_open_without_a_connected_channel(): void
    {
        $handoff = WhatsappHandoffRequest::factory()->create();
        $this->authorized_user(['manage whatsapp handoffs'], $handoff->school);
        $staff = auth()->user();

        try {
            app(ReplyToWhatsappHandoff::class)->reply($handoff, 'Hello', $staff);
            $this->fail('A reply was sent with no channel.');
        } catch (InvalidValueException) {
            $this->assertSame(WhatsappHandoffStatus::Open, $handoff->refresh()->status);
        }
    }

    public function test_page_requires_the_permission(): void
    {
        $this->authorized_user([]);

        $this->get(route('whatsapp-handoffs.index'))->assertForbidden();
    }

    public function test_staff_can_reply_from_the_inbox(): void
    {
        [$organization, $school] = $this->connectedCampus();
        $handoff = WhatsappHandoffRequest::factory()->create([
            'school_id' => $school->id,
            'organization_id' => $organization->id,
        ]);
        $this->authorized_user(['manage whatsapp handoffs'], $school);

        $this->get(route('whatsapp-handoffs.index'))->assertOk()->assertSee($handoff->guardian_phone);

        Livewire::test(WhatsappHandoffInbox::class)
            ->set('replies.'.$handoff->id, 'On our way')
            ->call('reply', $handoff->id)
            ->assertHasNoErrors();

        $this->assertSame(WhatsappHandoffStatus::Closed, $handoff->refresh()->status);
    }

    public function test_inbox_requires_a_written_reply(): void
    {
        [$organization, $school] = $this->connectedCampus();
        $handoff = WhatsappHandoffRequest::factory()->create([
            'school_id' => $school->id,
            'organization_id' => $organization->id,
        ]);
        $this->authorized_user(['manage whatsapp handoffs'], $school);

        Livewire::test(WhatsappHandoffInbox::class)
            ->call('reply', $handoff->id)
            ->assertHasErrors(['replies.'.$handoff->id]);

        $this->assertSame(WhatsappHandoffStatus::Open, $handoff->refresh()->status);
    }
}
