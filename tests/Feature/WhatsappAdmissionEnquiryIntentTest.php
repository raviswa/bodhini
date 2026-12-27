<?php

namespace Tests\Feature;

use App\Actions\Admissions\RecordWhatsappHandoffAsAdmissionEnquiry;
use App\Enums\AdmissionEnquirySource;
use App\Livewire\WhatsappHandoffInbox;
use App\Models\AdmissionEnquiry;
use App\Models\Organization;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\WhatsappHandoffRequest;
use App\Services\Autom8\Autom8WebhookSignatureVerifier;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsappAdmissionEnquiryIntentTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    private function signedWebhookPost(TenantWhatsappChannel $channel, string $body): TestResponse
    {
        $timestamp = (string) time();
        $signature = app(Autom8WebhookSignatureVerifier::class)->sign(
            $timestamp,
            $body,
            (string) $channel->webhook_secret_primary,
        );

        /** @var array{event_id?: string} $decoded */
        $decoded = json_decode($body, true) ?? [];

        return $this->call(
            'POST',
            '/api/v1/autom8/channels/'.$channel->webhook_channel_uuid.'/events',
            [],
            [],
            [],
            [
                'HTTP_X-Autom8-Timestamp' => $timestamp,
                'HTTP_X-Autom8-Event-Id' => (string) ($decoded['event_id'] ?? Str::ulid()),
                'HTTP_X-Autom8-Signature' => $signature,
                'CONTENT_TYPE' => 'application/json',
            ],
            $body,
        );
    }

    /**
     * @return array{0: School, 1: TenantWhatsappChannel}
     */
    private function campusChannel(): array
    {
        $school = $this->workingSchool();

        if ($school->organization_id === null) {
            $school->update(['organization_id' => Organization::factory()->create()->id]);
            $school->refresh();
        }

        $channel = TenantWhatsappChannel::factory()->forOrganization($school->organization)->connected()->create([
            'school_id' => $school->id,
            'campus_key' => $school->public_id,
            'autom8_workspace_id' => (string) Str::ulid(),
            'autom8_channel_id' => (string) Str::ulid(),
        ]);

        school_context()->set($school, remember: false);

        return [$school, $channel];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function leadBody(TenantWhatsappChannel $channel, School $school, array $data): string
    {
        return json_encode([
            'schema_version' => '1.0',
            'event' => 'lead.captured',
            'event_id' => (string) Str::ulid(),
            'occurred_at' => now()->toIso8601String(),
            'workspace_id' => $channel->autom8_workspace_id,
            'channel_id' => $channel->autom8_channel_id,
            'campus_key' => $school->public_id,
            'correlation_id' => (string) Str::ulid(),
            'data' => $data,
        ], JSON_THROW_ON_ERROR);
    }

    public function test_lead_without_admission_intent_does_not_open_an_admission_enquiry(): void
    {
        [$school, $channel] = $this->campusChannel();

        $this->signedWebhookPost($channel, $this->leadBody($channel, $school, [
            'phone' => '+919911122233',
            'name' => 'Prospect Parent',
            'source' => 'whatsapp',
        ]))->assertNoContent();

        $this->assertSame(0, AdmissionEnquiry::query()->where('school_id', $school->id)->count());
    }

    public function test_lead_with_admission_intent_opens_an_enquiry_on_the_channel_campus(): void
    {
        [$school, $channel] = $this->campusChannel();

        $this->signedWebhookPost($channel, $this->leadBody($channel, $school, [
            'phone' => '+919911122233',
            'parent_name' => 'Prospect Parent',
            'child_name' => 'Ira',
            'source' => 'whatsapp',
            'intent' => 'admission',
            'note' => 'Asked about LKG admission',
        ]))->assertNoContent();

        $this->assertDatabaseHas('admission_enquiries', [
            'school_id' => $school->id,
            'source' => AdmissionEnquirySource::Autom8Lead->value,
            'contact_phone' => '+919911122233',
            'contact_name' => 'Prospect Parent',
            'child_name' => 'Ira',
        ]);
    }

    public function test_staff_can_mark_an_unknown_whatsapp_handoff_as_an_admission_enquiry(): void
    {
        [$school] = $this->campusChannel();
        $handoff = WhatsappHandoffRequest::factory()->create([
            'school_id' => $school->id,
            'organization_id' => $school->organization_id,
            'guardian_phone' => '+919900000044',
            'student_record_id' => null,
            'reason' => 'ask_for_person',
        ]);

        $this->authorized_user(['manage whatsapp handoffs', 'manage admission enquiries'], $school);

        Livewire::test(WhatsappHandoffInbox::class)
            ->call('recordAsAdmissionEnquiry', $handoff->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('admission_enquiries', [
            'school_id' => $school->id,
            'contact_phone' => '+919900000044',
            'source' => AdmissionEnquirySource::Whatsapp->value,
        ]);
    }

    public function test_staff_cannot_mark_a_linked_parent_handoff_as_an_admission_enquiry(): void
    {
        [$school] = $this->campusChannel();
        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $handoff = WhatsappHandoffRequest::factory()->create([
            'school_id' => $school->id,
            'organization_id' => $school->organization_id,
            'student_record_id' => $enrollment->id,
        ]);
        $this->authorized_user(['manage whatsapp handoffs', 'manage admission enquiries'], $school);

        $this->expectExceptionMessage('already linked to a child');

        app(RecordWhatsappHandoffAsAdmissionEnquiry::class)->record($handoff, auth()->user());
    }
}
