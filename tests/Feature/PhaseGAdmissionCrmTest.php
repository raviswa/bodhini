<?php

namespace Tests\Feature;

use App\Actions\Admissions\RecordAutom8AdmissionLead;
use App\Actions\Organization\GrantOrganizationMembership;
use App\Enums\AdmissionEnquirySource;
use App\Livewire\AdmissionEnquiriesBoard;
use App\Livewire\OrganizationDashboard;
use App\Models\AdmissionEnquiry;
use App\Models\Organization;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PhaseGAdmissionCrmTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_the_enquiries_page_renders_for_someone_who_can_read_it(): void
    {
        $this->authorized_user(['read admission enquiries'])
            ->get(route('admissions.enquiries.index'))
            ->assertOk()
            ->assertSee('Admission enquiries')
            ->assertSee('New enquiry');
    }

    public function test_admission_enquiries_page_requires_permission(): void
    {
        $this->authorized_user([]);

        $this->get(route('admissions.enquiries.index'))->assertForbidden();
    }

    public function test_staff_can_record_enquiry_and_autom8_lead_upsert(): void
    {
        $this->authorized_user(['read admission enquiries', 'manage admission enquiries']);

        Livewire::test(AdmissionEnquiriesBoard::class)
            ->set('contact_name', 'Priya Sharma')
            ->set('contact_phone', '+919876543210')
            ->set('child_name', 'Aarav')
            ->call('createEnquiry')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('admission_enquiries', [
            'contact_name' => 'Priya Sharma',
            'contact_phone' => '+919876543210',
            'source' => AdmissionEnquirySource::WalkIn->value,
        ]);

        $school = $this->workingSchool();
        app(RecordAutom8AdmissionLead::class)->upsert($school, 'lead-abc', [
            'contact_name' => 'WhatsApp prospect',
            'contact_phone' => '+919111111111',
            'notes' => 'Interested in preschool',
        ]);

        $this->assertDatabaseHas('admission_enquiries', [
            'school_id' => $school->id,
            'external_lead_id' => 'lead-abc',
            'source' => AdmissionEnquirySource::Autom8Lead->value,
        ]);

        app(RecordAutom8AdmissionLead::class)->upsert($school, 'lead-abc', [
            'notes' => 'Updated note',
        ]);

        $this->assertSame(1, AdmissionEnquiry::query()->where('external_lead_id', 'lead-abc')->count());
        $lead = AdmissionEnquiry::query()->where('external_lead_id', 'lead-abc')->first();
        $this->assertStringContainsString('Updated', $lead->notes ?? '');
    }

    public function test_organization_dashboard_includes_operations_metrics(): void
    {
        $school = $this->workingSchool();
        $organization = Organization::query()->findOrFail($school->organization_id);

        AdmissionEnquiry::factory()->create([
            'organization_id' => $organization->id,
            'school_id' => $school->id,
        ]);

        $manager = User::factory()->create();
        app(GrantOrganizationMembership::class)->grant($manager, $organization);

        Livewire::actingAs($manager)
            ->test(OrganizationDashboard::class, ['organization' => $organization])
            ->call('loadDashboard')
            ->assertSet('loaded', true)
            ->assertSet('campusOperations.'.$school->id.'.open_enquiries', 1);
    }
}
