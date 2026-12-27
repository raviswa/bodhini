<?php

namespace Tests\Feature;

use App\Actions\Identity\ChangeGuardianLink;
use App\Enums\AdmissionEnquirySource;
use App\Enums\AdmissionEnquiryStatus;
use App\Enums\Feature;
use App\Enums\PortalArea;
use App\Models\AcademicLevel;
use App\Models\AdmissionEnquiry;
use App\Models\Program;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\ParentApi\ParentMenuCapabilities;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSchoolFormTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_outsider_phone_opens_the_enquiry_form_with_campus_classes(): void
    {
        $school = $this->workingSchool();
        $level = AcademicLevel::factory()->create([
            'school_id' => $school->id,
            'name' => 'Playgroup',
        ]);
        Program::factory()->create([
            'school_id' => $school->id,
            'name' => 'Phonics Club',
        ]);

        $this->post(route('public-school.identify', $school->public_id), [
            'phone' => '9800000001',
        ])->assertRedirect(route('public-school.enquiry', $school->public_id));

        $this->get(route('public-school.enquiry', $school->public_id))
            ->assertOk()
            ->assertSee('Playgroup')
            ->assertSee('Phonics Club')
            ->assertSee($level->name);
    }

    public function test_enrolled_parent_phone_opens_the_configured_family_forms(): void
    {
        $school = $this->workingSchool();
        $guardian = $this->enrolledGuardian($school);

        features()->enable(Feature::Portal, $school->id, config: [
            PortalArea::Invoices->value => true,
            PortalArea::Results->value => false,
        ]);

        $this->post(route('public-school.identify', $school->public_id), [
            'phone' => $guardian->phone,
        ])->assertRedirect(route('public-school.parent', $school->public_id));

        $this->get(route('public-school.parent', $school->public_id))
            ->assertOk()
            ->assertSee('Invoices and payments')
            ->assertDontSee('Results');
    }

    public function test_outsider_enquiry_is_recorded_against_the_campus(): void
    {
        $school = $this->workingSchool();
        $level = AcademicLevel::factory()->create([
            'school_id' => $school->id,
            'name' => 'Pre-KG',
        ]);

        $this->post(route('public-school.enquiry.store', $school->public_id), [
            'contact_name' => 'Asha',
            'contact_phone' => '9800000002',
            'child_name' => 'Ira',
            'academic_level_id' => $level->id,
            'notes' => 'Looking for a morning seat',
        ])->assertRedirect(route('public-school.enquiry', $school->public_id));

        $enquiry = AdmissionEnquiry::query()->where('school_id', $school->id)->first();

        $this->assertNotNull($enquiry);
        $this->assertSame(AdmissionEnquirySource::Website, $enquiry->source);
        $this->assertSame('Asha', $enquiry->contact_name);
        $this->assertSame('+919800000002', $enquiry->contact_phone);
        $this->assertStringContainsString('Class: Pre-KG', (string) $enquiry->notes);
    }

    public function test_parent_cannot_use_the_outsider_enquiry_form(): void
    {
        $school = $this->workingSchool();
        $guardian = $this->enrolledGuardian($school);

        $this->post(route('public-school.enquiry.store', $school->public_id), [
            'contact_name' => $guardian->name,
            'contact_phone' => $guardian->phone,
            'child_name' => 'Ira',
        ])->assertRedirect(route('public-school.parent', $school->public_id));

        $this->assertSame(0, AdmissionEnquiry::query()->where('school_id', $school->id)->count());
    }

    public function test_outsider_admission_uses_campus_classes(): void
    {
        $school = $this->workingSchool();
        $level = AcademicLevel::factory()->create([
            'school_id' => $school->id,
            'name' => 'L.K.G',
        ]);

        $this->get(route('public-school.admission', $school->public_id))
            ->assertOk()
            ->assertSee('L.K.G');

        $this->post(route('public-school.admission.store', $school->public_id), [
            'contact_name' => 'Asha',
            'contact_phone' => '9800000003',
            'child_name' => 'Ira',
            'academic_level_id' => $level->id,
        ])->assertRedirect(route('public-school.admission', $school->public_id));

        $enquiry = AdmissionEnquiry::query()->where('school_id', $school->id)->first();

        $this->assertNotNull($enquiry);
        $this->assertSame(AdmissionEnquiryStatus::Application, $enquiry->status);
    }

    public function test_closed_invoice_page_hides_parent_fee_menu(): void
    {
        $school = $this->workingSchool();
        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);

        features()->enable(Feature::Portal, $school->id, config: [
            PortalArea::Invoices->value => false,
        ]);

        $capabilities = app(ParentMenuCapabilities::class)->forEnrollment($enrollment);

        $this->assertNotContains('fees_and_receipts', $capabilities);
        $this->assertContains('talk_to_school', $capabilities);
    }

    public function test_another_campus_class_is_not_listed(): void
    {
        $school = $this->workingSchool();
        AcademicLevel::factory()->create([
            'school_id' => $school->id,
            'name' => 'Campus A Playgroup',
        ]);

        $other = School::factory()->create();
        AcademicLevel::factory()->create([
            'school_id' => $other->id,
            'name' => 'Campus B Only',
        ]);

        $this->get(route('public-school.enquiry', $school->public_id))
            ->assertOk()
            ->assertSee('Campus A Playgroup')
            ->assertDontSee('Campus B Only');
    }

    private function enrolledGuardian(School $school): User
    {
        school_context()->set($school, remember: false);

        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $guardian = User::factory()->create(['phone' => '+919876543210']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $this->memberOf($school));

        return $guardian;
    }
}
