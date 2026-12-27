<?php

namespace Tests\Feature;

use App\Enums\AdmissionEnquiryStatus;
use App\Livewire\AdmissionEnquiriesBoard;
use App\Models\AdmissionEnquiry;
use App\Models\Organization;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8WebhookSignatureVerifier;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class StageChangeVisibilityTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_a_failed_stage_change_is_visible_on_the_admissions_board(): void
    {
        $school = $this->workingSchool();
        $enquiry = AdmissionEnquiry::factory()->create([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
            'status' => AdmissionEnquiryStatus::Enquiry,
            'stage_change_status' => 'failed',
            'stage_change_requested_stage' => 'admitted',
            'stage_change_error' => 'stage_change_invalid',
        ]);

        $this->authorized_user(['read admission enquiries']);

        Livewire::test(AdmissionEnquiriesBoard::class)
            ->assertSee('Stage change failed')
            ->assertSee($enquiry->contact_phone);
    }

    public function test_a_pending_stage_change_is_visible_on_the_admissions_board(): void
    {
        $school = $this->workingSchool();
        AdmissionEnquiry::factory()->create([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
            'stage_change_status' => 'pending',
            'stage_change_requested_stage' => 'contacted',
        ]);

        $this->authorized_user(['read admission enquiries']);

        Livewire::test(AdmissionEnquiriesBoard::class)
            ->assertSee('Stage change pending');
    }

    public function test_applying_a_stage_change_marks_the_request_applied(): void
    {
        $school = $this->workingSchool();
        $organization = $school->organization;
        $this->assertInstanceOf(Organization::class, $organization);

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
            'event_id' => '01ARZ3NDEKTSV4RRFFQ69G5FCH',
            'occurred_at' => now()->toIso8601String(),
            'workspace_id' => $channel->autom8_workspace_id,
            'channel_id' => $channel->autom8_channel_id,
            'campus_key' => $school->public_id,
            'correlation_id' => (string) Str::ulid(),
            'data' => [
                'request_id' => (string) Str::uuid(),
                'lead_external_id' => $enquiry->public_id,
                'requested_stage' => 'contacted',
                'writer' => 'bodhini',
            ],
        ], JSON_THROW_ON_ERROR);

        $timestamp = (string) time();
        $signature = app(Autom8WebhookSignatureVerifier::class)->sign(
            $timestamp,
            $body,
            (string) $channel->webhook_secret_primary,
        );

        $this->call(
            'POST',
            '/api/v1/autom8/channels/'.$channel->webhook_channel_uuid.'/events',
            [],
            [],
            [],
            [
                'HTTP_X-Autom8-Timestamp' => $timestamp,
                'HTTP_X-Autom8-Event-Id' => '01ARZ3NDEKTSV4RRFFQ69G5FCH',
                'HTTP_X-Autom8-Signature' => $signature,
                'CONTENT_TYPE' => 'application/json',
            ],
            $body,
        )->assertNoContent();

        $enquiry->refresh();
        $this->assertSame(AdmissionEnquiryStatus::Contacted, $enquiry->status);
        $this->assertSame('applied', $enquiry->stage_change_status);
    }
}
