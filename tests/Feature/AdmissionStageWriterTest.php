<?php

namespace Tests\Feature;

use App\Actions\Admissions\AdvanceAdmissionEnquiry;
use App\Actions\Admissions\ApplyAutom8AdmissionStageChange;
use App\Actions\Admissions\RecordAdmissionEnquiry;
use App\Contracts\Autom8\Autom8Client;
use App\Enums\AdmissionEnquirySource;
use App\Enums\AdmissionEnquiryStatus;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\FakeAutom8Client;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionStageWriterTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    /**
     * @return array{0: School, 1: TenantWhatsappChannel, 2: FakeAutom8Client}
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

        $fake = app(Autom8Client::class);
        $this->assertInstanceOf(FakeAutom8Client::class, $fake);

        return [$school, $channel, $fake];
    }

    public function test_recording_an_enquiry_pushes_bodhini_state(): void
    {
        [$school, , $fake] = $this->campusWithChannel();

        $enquiry = app(RecordAdmissionEnquiry::class)->create($school, [
            'contact_name' => 'Meera Nair',
            'contact_phone' => '+919876543210',
            'source' => AdmissionEnquirySource::WalkIn,
        ]);

        $this->assertNotEmpty($enquiry->public_id);
        $this->assertSame(1, $enquiry->partner_state_sequence);
        $this->assertCount(1, $fake->statePushes);
        $this->assertSame('enquiry', $fake->statePushes[0]['entity_type']);
        $this->assertSame($enquiry->public_id, $fake->statePushes[0]['bodhini_external_id']);
        $this->assertSame('enquiry', $fake->statePushes[0]['record']['stage']);
        $this->assertSame(1, $fake->statePushes[0]['sequence']);
    }

    public function test_advancing_an_enquiry_pushes_the_new_stage_with_a_higher_sequence(): void
    {
        [$school, , $fake] = $this->campusWithChannel();

        $enquiry = app(RecordAdmissionEnquiry::class)->create($school, [
            'contact_name' => 'Meera Nair',
            'contact_phone' => '+919876543210',
        ]);

        $enquiry = app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::Contacted);

        $this->assertSame(AdmissionEnquiryStatus::Contacted, $enquiry->status);
        $this->assertSame(2, $enquiry->partner_state_sequence);
        $this->assertCount(2, $fake->statePushes);
        $this->assertSame('contacted', $fake->statePushes[1]['record']['stage']);
        $this->assertSame(2, $fake->statePushes[1]['sequence']);
    }

    public function test_an_autom8_stage_request_is_applied_by_bodhini_and_pushed_back(): void
    {
        [$school, , $fake] = $this->campusWithChannel();

        $enquiry = app(RecordAdmissionEnquiry::class)->create($school, [
            'contact_name' => 'Meera Nair',
            'contact_phone' => '+919876543210',
        ]);

        $updated = app(ApplyAutom8AdmissionStageChange::class)->apply($school->organization, [
            'lead_external_id' => $enquiry->public_id,
            'requested_stage' => 'Tour booked',
        ]);

        $this->assertSame(AdmissionEnquiryStatus::VisitScheduled, $updated->status);
        $this->assertSame('visit_scheduled', $fake->statePushes[array_key_last($fake->statePushes)]['record']['stage']);
        $this->assertSame($updated->partner_state_sequence, $fake->statePushes[array_key_last($fake->statePushes)]['sequence']);
    }

    public function test_a_repeated_stage_request_does_not_push_again(): void
    {
        [$school, , $fake] = $this->campusWithChannel();

        $enquiry = app(RecordAdmissionEnquiry::class)->create($school, [
            'contact_name' => 'Meera Nair',
            'contact_phone' => '+919876543210',
        ]);
        $enquiry = app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::Visited);
        $pushes = count($fake->statePushes);

        $again = app(ApplyAutom8AdmissionStageChange::class)->apply($school->organization, [
            'lead_external_id' => $enquiry->public_id,
            'requested_stage' => 'visited',
        ]);

        $this->assertSame(AdmissionEnquiryStatus::Visited, $again->status);
        $this->assertCount($pushes, $fake->statePushes);
    }
}
