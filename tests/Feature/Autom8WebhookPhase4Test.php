<?php

namespace Tests\Feature;

use App\Enums\AdmissionEnquirySource;
use App\Enums\AdmissionEnquiryStatus;
use App\Models\AdmissionEnquiry;
use App\Models\Autom8WebhookEvent;
use App\Models\Organization;
use App\Models\School;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8WebhookSignatureVerifier;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class Autom8WebhookPhase4Test extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    private function signedWebhookPost(TenantWhatsappChannel $channel, string $body, ?string $eventId = null): TestResponse
    {
        $timestamp = (string) time();
        $signature = app(Autom8WebhookSignatureVerifier::class)->sign(
            $timestamp,
            $body,
            (string) $channel->webhook_secret_primary,
        );

        if ($eventId === null) {
            /** @var array{event_id?: string} $decoded */
            $decoded = json_decode($body, true) ?? [];
            $eventId = (string) ($decoded['event_id'] ?? Str::ulid());
        }

        $path = '/api/v1/autom8/channels/'.$channel->webhook_channel_uuid.'/events';

        return $this->call(
            'POST',
            $path,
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

    public function test_signed_lead_webhook_creates_admission_enquiry(): void
    {
        $organization = Organization::factory()->create();
        $school = School::factory()->create(['organization_id' => $organization->id]);
        $channel = TenantWhatsappChannel::factory()->forOrganization($organization)->connected()->create([
            'school_id' => $school->id,
            'campus_key' => $school->public_id,
            'autom8_workspace_id' => (string) Str::ulid(),
            'autom8_channel_id' => (string) Str::ulid(),
        ]);

        $body = json_encode([
            'schema_version' => '1.0',
            'event' => 'lead.captured',
            'event_id' => '01ARZ3NDEKTSV4RRFFQ69G5FCE',
            'occurred_at' => now()->toIso8601String(),
            'workspace_id' => $channel->autom8_workspace_id,
            'channel_id' => $channel->autom8_channel_id,
            'campus_key' => $school->public_id,
            'correlation_id' => (string) Str::ulid(),
            'data' => [
                'phone' => '+919911122233',
                'name' => 'Prospect Parent',
                'source' => 'whatsapp',
                'intent' => 'enquiry',
            ],
        ], JSON_THROW_ON_ERROR);

        $this->signedWebhookPost($channel, $body)->assertNoContent();

        $this->assertDatabaseHas('admission_enquiries', [
            'school_id' => $school->id,
            'external_lead_id' => '01ARZ3NDEKTSV4RRFFQ69G5FCE',
            'source' => AdmissionEnquirySource::Autom8Lead->value,
            'contact_phone' => '+919911122233',
        ]);
    }

    public function test_webhook_event_id_is_deduped(): void
    {
        $organization = Organization::factory()->create();
        $school = School::factory()->create(['organization_id' => $organization->id]);
        $channel = TenantWhatsappChannel::factory()->forOrganization($organization)->connected()->create([
            'campus_key' => $school->public_id,
        ]);
        $body = json_encode([
            'schema_version' => '1.0',
            'event' => 'handoff.requested',
            'event_id' => '01ARZ3NDEKTSV4RRFFQ69G5FCF',
            'occurred_at' => now()->toIso8601String(),
            'workspace_id' => $channel->autom8_workspace_id,
            'channel_id' => $channel->autom8_channel_id,
            'campus_key' => $channel->campus_key,
            'correlation_id' => (string) Str::ulid(),
            'data' => ['phone' => '+919900000000', 'reason' => 'ask_for_person'],
        ], JSON_THROW_ON_ERROR);

        $this->signedWebhookPost($channel, $body)->assertNoContent();
        $this->signedWebhookPost($channel, $body)->assertNoContent();

        $this->assertSame(1, Autom8WebhookEvent::query()->where('tenant_whatsapp_channel_id', $channel->id)->count());
    }

    public function test_leave_requested_fixture_creates_pending_leave_row(): void
    {
        $organization = Organization::factory()->create();
        $school = School::factory()->create(['organization_id' => $organization->id]);
        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $channel = TenantWhatsappChannel::factory()->forOrganization($organization)->connected()->create([
            'campus_key' => $school->public_id,
            'autom8_workspace_id' => (string) Str::ulid(),
            'autom8_channel_id' => (string) Str::ulid(),
        ]);

        $fixture = json_decode(
            (string) file_get_contents(base_path('docs/contracts/bodhini/v1/fixtures/webhook-leave-requested.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $envelope = $fixture['body'];
        $envelope['workspace_id'] = $channel->autom8_workspace_id;
        $envelope['channel_id'] = $channel->autom8_channel_id;
        $envelope['campus_key'] = $school->public_id;
        $envelope['data']['child_id'] = $enrollment->public_id;

        $body = json_encode($envelope, JSON_THROW_ON_ERROR);

        $this->signedWebhookPost($channel, $body)->assertNoContent();

        $this->assertInstanceOf(
            StudentGuardianLeaveRequest::class,
            StudentGuardianLeaveRequest::query()->where('external_event_id', $envelope['event_id'])->first(),
        );
    }

    public function test_stage_change_webhook_is_applied_by_bodhini(): void
    {
        $organization = Organization::factory()->create();
        $school = School::factory()->create(['organization_id' => $organization->id]);
        $channel = TenantWhatsappChannel::factory()->forOrganization($organization)->connected()->create([
            'school_id' => $school->id,
            'campus_key' => $school->public_id,
            'autom8_workspace_id' => (string) Str::ulid(),
            'autom8_channel_id' => (string) Str::ulid(),
        ]);
        $enquiry = AdmissionEnquiry::factory()->create([
            'organization_id' => $organization->id,
            'school_id' => $school->id,
            'status' => AdmissionEnquiryStatus::Enquiry,
        ]);

        $body = json_encode([
            'schema_version' => '1.0',
            'event' => 'lead.stage_change_requested',
            'event_id' => '01ARZ3NDEKTSV4RRFFQ69G5FCG',
            'occurred_at' => now()->toIso8601String(),
            'workspace_id' => $channel->autom8_workspace_id,
            'channel_id' => $channel->autom8_channel_id,
            'campus_key' => $school->public_id,
            'correlation_id' => (string) Str::ulid(),
            'data' => [
                'lead_external_id' => $enquiry->public_id,
                'requested_stage' => 'contacted',
                'writer' => 'bodhini',
            ],
        ], JSON_THROW_ON_ERROR);

        $this->signedWebhookPost($channel, $body)->assertNoContent();

        $this->assertSame(AdmissionEnquiryStatus::Contacted, $enquiry->refresh()->status);
    }
}
