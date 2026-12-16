<?php

namespace Tests\Feature;

use App\Actions\Admissions\AdvanceAdmissionEnquiry;
use App\Actions\Admissions\RecordAutom8AdmissionLead;
use App\Enums\AdmissionEnquiryStatus;
use App\Models\AdmissionEnquiry;
use App\Models\Autom8OutboxEvent;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionTourBookingTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    /**
     * @return array{0: School, 1: TenantWhatsappChannel}
     */
    private function campusWithChannel(): array
    {
        $school = $this->workingSchool();

        if ($school->organization_id === null) {
            $school->update(['organization_id' => Organization::factory()->create()->id]);
            $school->refresh();
        }

        $channel = TenantWhatsappChannel::factory()
            ->forOrganization($school->organization)
            ->connected()
            ->create(['school_id' => $school->id, 'campus_key' => $school->public_id]);

        school_context()->set($school, remember: false);

        return [$school, $channel];
    }

    public function test_two_leads_with_the_same_phone_make_one_open_enquiry(): void
    {
        [$school] = $this->campusWithChannel();

        $first = app(RecordAutom8AdmissionLead::class)->upsert($school, 'lead-1', [
            'contact_name' => 'Meera Nair',
            'contact_phone' => '98765 43210',
            'notes' => 'Asked about fees',
        ]);

        $second = app(RecordAutom8AdmissionLead::class)->upsert($school, 'lead-2', [
            'contact_name' => 'Prospect',
            'contact_phone' => '+919876543210',
            'notes' => 'Asked about transport',
        ]);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, AdmissionEnquiry::query()->where('school_id', $school->id)->count());
        $this->assertSame('+919876543210', $second->contact_phone);
        $this->assertSame('Meera Nair', $second->contact_name);
        $this->assertSame("Asked about fees\nAsked about transport", $second->notes);
    }

    public function test_a_closed_enquiry_does_not_absorb_a_new_lead(): void
    {
        [$school] = $this->campusWithChannel();

        AdmissionEnquiry::factory()->create([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
            'status' => AdmissionEnquiryStatus::Lost,
            'contact_phone' => '+919876543210',
        ]);

        app(RecordAutom8AdmissionLead::class)->upsert($school, 'lead-9', [
            'contact_name' => 'Meera Nair',
            'contact_phone' => '+919876543210',
        ]);

        $this->assertSame(2, AdmissionEnquiry::query()->where('school_id', $school->id)->count());
    }

    public function test_a_tour_lead_with_a_time_schedules_the_visit_and_queues_a_confirmation(): void
    {
        [$school, $channel] = $this->campusWithChannel();

        $enquiry = app(RecordAutom8AdmissionLead::class)->upsert($school, 'lead-tour', [
            'contact_name' => 'Meera Nair',
            'contact_phone' => '+919876543210',
            'intent' => 'tour',
            'visit_at' => '2026-12-20 10:30:00',
        ]);

        $this->assertSame(AdmissionEnquiryStatus::VisitScheduled, $enquiry->status);
        $this->assertNotNull($enquiry->visit_at);

        $outbox = Autom8OutboxEvent::query()->where('tenant_whatsapp_channel_id', $channel->id)->sole();
        $this->assertSame('tour_confirmation', $outbox->event_type);
        $this->assertSame('+919876543210', $outbox->payload['recipient']);
        $this->assertSame('Meera Nair', $outbox->payload['variables']['guardian_name']);
        $this->assertSame($school->name, $outbox->payload['variables']['campus_name']);
        $this->assertStringContainsString('20 Dec 2026', $outbox->payload['variables']['tour_at']);
    }

    public function test_a_lead_without_a_tour_intent_keeps_the_enquiry_status_and_sends_nothing(): void
    {
        [$school, $channel] = $this->campusWithChannel();

        $enquiry = app(RecordAutom8AdmissionLead::class)->upsert($school, 'lead-plain', [
            'contact_name' => 'Meera Nair',
            'contact_phone' => '+919876543210',
            'visit_at' => '2026-12-20 10:30:00',
        ]);

        $this->assertSame(AdmissionEnquiryStatus::Enquiry, $enquiry->status);
        $this->assertNull($enquiry->visit_at);
        $this->assertSame(0, $channel->outboxEvents()->count());
    }

    public function test_a_repeated_tour_lead_does_not_confirm_twice(): void
    {
        [$school, $channel] = $this->campusWithChannel();
        $payload = [
            'contact_name' => 'Meera Nair',
            'contact_phone' => '+919876543210',
            'intent' => 'book_tour',
            'visit_at' => '2026-12-20 10:30:00',
        ];

        app(RecordAutom8AdmissionLead::class)->upsert($school, 'lead-a', $payload);
        app(RecordAutom8AdmissionLead::class)->upsert($school, 'lead-b', $payload);

        $this->assertSame(1, AdmissionEnquiry::query()->where('school_id', $school->id)->count());
        $this->assertSame(1, $channel->outboxEvents()->count());
    }

    public function test_staff_scheduling_a_visit_queues_a_confirmation(): void
    {
        [$school, $channel] = $this->campusWithChannel();
        $enquiry = AdmissionEnquiry::factory()->create([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
            'contact_phone' => '+919811100011',
        ]);

        app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::VisitScheduled, [
            'visit_at' => now()->addDays(3),
        ]);

        $this->assertSame(1, $channel->outboxEvents()->where('event_type', 'tour_confirmation')->count());
    }

    public function test_scheduling_a_visit_without_a_time_sends_nothing(): void
    {
        [$school, $channel] = $this->campusWithChannel();
        $enquiry = AdmissionEnquiry::factory()->create([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
        ]);

        app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::VisitScheduled);

        $this->assertSame(0, $channel->outboxEvents()->count());
    }

    public function test_a_blocked_confirmation_never_breaks_the_booking(): void
    {
        [$school, $channel] = $this->campusWithChannel();
        $channel->forceFill(['enabled_workflows' => ['tour_confirmation' => false]])->save();
        $enquiry = AdmissionEnquiry::factory()->create([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
        ]);

        $enquiry = app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::VisitScheduled, [
            'visit_at' => now()->addDays(2),
        ]);

        $this->assertSame(AdmissionEnquiryStatus::VisitScheduled, $enquiry->status);
        $this->assertSame(0, Autom8OutboxEvent::query()->count());
    }

    public function test_a_campus_without_a_connected_channel_books_the_visit_quietly(): void
    {
        $school = School::factory()->create();
        $enquiry = AdmissionEnquiry::factory()->create([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
        ]);

        $enquiry = app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::VisitScheduled, [
            'visit_at' => now()->addDays(2),
        ]);

        $this->assertSame(AdmissionEnquiryStatus::VisitScheduled, $enquiry->status);
        $this->assertSame(0, Autom8OutboxEvent::query()->count());
    }
}
