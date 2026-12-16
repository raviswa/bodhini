<?php

namespace Tests\Feature;

use App\Actions\Admissions\AdvanceAdmissionEnquiry;
use App\Actions\Admissions\ProvisionParentFromAdmissionEnquiry;
use App\Actions\Admissions\RecordAutom8AdmissionLead;
use App\Enums\AdmissionEnquiryStatus;
use App\Enums\AuditAction;
use App\Exceptions\InvalidValueException;
use App\Models\AdmissionEnquiry;
use App\Models\AuditEvent;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdmissionParentProvisioningTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    private function enquiry(array $attributes = []): AdmissionEnquiry
    {
        $school = $this->workingSchool();

        return AdmissionEnquiry::factory()->create(array_merge([
            'organization_id' => $school->organization_id,
            'school_id' => $school->id,
            'contact_name' => 'Meera Nair',
            'contact_phone' => '+919876543210',
        ], $attributes));
    }

    private function parentWithPhone(string $phone): User
    {
        $parent = User::factory()->create(['phone' => $phone]);
        $parent->assignRole('parent');
        $parent->parentRecord()->create(['user_id' => $parent->id]);

        return $parent;
    }

    public function test_admitting_an_enquiry_with_a_new_phone_creates_a_guardian(): void
    {
        Notification::fake();
        $this->authorized_user([]);
        $staff = auth()->user();
        $enquiry = $this->enquiry(['contact_phone' => '98765 43210']);

        $enquiry = app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::Admitted, [], $staff);

        $this->assertSame(AdmissionEnquiryStatus::Admitted, $enquiry->status);
        $parent = User::query()->where('phone', '+919876543210')->sole();
        $this->assertSame('Meera Nair', $parent->name);
        $this->assertTrue($parent->hasRole('parent'));
        $this->assertNotNull($parent->parentRecord);
        $this->assertSame($parent->id, $enquiry->converted_user_id);
        $this->assertDatabaseHas('audit_events', ['action' => AuditAction::AdmissionEnquiryParentProvisioned->value, 'subject_id' => $enquiry->id]);
    }

    public function test_the_contact_email_is_used_when_the_enquiry_has_one(): void
    {
        Notification::fake();
        $this->authorized_user([]);
        $staff = auth()->user();
        $enquiry = $this->enquiry(['contact_email' => 'meera@example.com']);

        app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::Admitted, [], $staff);

        $this->assertSame('meera@example.com', User::query()->where('phone', '+919876543210')->sole()->email);
    }

    public function test_the_new_guardian_is_linked_to_a_learner_already_on_the_enquiry(): void
    {
        Notification::fake();
        $this->authorized_user([]);
        $staff = auth()->user();
        $learner = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id])->user;
        $enquiry = $this->enquiry(['converted_user_id' => $learner->id]);

        $enquiry = app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::Admitted, [], $staff);

        $parent = User::query()->where('phone', '+919876543210')->sole();
        $this->assertTrue($parent->parentRecord->students()->whereKey($learner->id)->exists());
        $this->assertSame($learner->id, $enquiry->converted_user_id);
    }

    public function test_an_existing_guardian_phone_is_not_linked_to_the_child_automatically(): void
    {
        Notification::fake();
        $this->authorized_user([]);
        $staff = auth()->user();
        $existing = $this->parentWithPhone('+919876543210');
        $learner = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id])->user;
        $enquiry = $this->enquiry(['converted_user_id' => $learner->id]);

        $enquiry = app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::Admitted, [], $staff);

        $this->assertSame(AdmissionEnquiryStatus::Admitted, $enquiry->status);
        $this->assertSame(1, User::query()->where('phone', '+919876543210')->count());
        $this->assertSame(0, $existing->parentRecord->students()->count());
        $this->assertSame($learner->id, $enquiry->converted_user_id);

        $skipped = AuditEvent::query()->where('action', AuditAction::AdmissionEnquiryParentProvisionSkipped)->sole();
        $this->assertSame('provision:skipped_ambiguous', $skipped->context['provision']);
        $this->assertSame('existing_parent', $skipped->context['reason']);
    }

    public function test_two_guardians_on_one_phone_are_ambiguous_and_leave_the_enquiry_unlinked(): void
    {
        Notification::fake();
        $this->authorized_user([]);
        $staff = auth()->user();
        $this->parentWithPhone('+919876543210');
        $this->parentWithPhone('9876543210');
        $enquiry = $this->enquiry();

        $enquiry = app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::Admitted, [], $staff);

        $this->assertSame(AdmissionEnquiryStatus::Admitted, $enquiry->status);
        $this->assertNull($enquiry->converted_user_id);
        $this->assertSame(2, User::query()->whereIn('phone', ['+919876543210', '9876543210'])->count());
        $skipped = AuditEvent::query()->where('action', AuditAction::AdmissionEnquiryParentProvisionSkipped)->sole();
        $this->assertSame('provision:skipped_ambiguous', $skipped->context['provision']);
        $this->assertSame('ambiguous', $skipped->context['reason']);
    }

    public function test_the_action_refuses_an_existing_guardian_with_a_message_for_staff(): void
    {
        $this->authorized_user([]);
        $this->parentWithPhone('+919876543210');
        $enquiry = $this->enquiry(['status' => AdmissionEnquiryStatus::Admitted]);

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Link them to the child by hand');

        app(ProvisionParentFromAdmissionEnquiry::class)->provision($enquiry);
    }

    public function test_the_action_refuses_an_enquiry_with_no_phone(): void
    {
        $this->authorized_user([]);
        $enquiry = $this->enquiry(['status' => AdmissionEnquiryStatus::Admitted, 'contact_phone' => '']);

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('no phone number');

        app(ProvisionParentFromAdmissionEnquiry::class)->provision($enquiry);
    }

    public function test_the_action_refuses_an_enquiry_that_is_not_admitted(): void
    {
        $this->authorized_user([]);
        $enquiry = $this->enquiry(['status' => AdmissionEnquiryStatus::Offered]);

        $this->expectException(InvalidValueException::class);

        try {
            app(ProvisionParentFromAdmissionEnquiry::class)->provision($enquiry);
        } finally {
            $this->assertSame(0, User::query()->where('phone', '+919876543210')->count());
        }
    }

    public function test_no_guardian_is_created_before_admission(): void
    {
        Notification::fake();
        $this->authorized_user([]);
        $staff = auth()->user();
        $school = $this->workingSchool();

        $enquiry = app(RecordAutom8AdmissionLead::class)->upsert($school, 'lead-77', [
            'contact_name' => 'Meera Nair',
            'contact_phone' => '+919876543210',
        ]);
        $enquiry = app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::Visited, [], $staff);
        $enquiry = app(AdvanceAdmissionEnquiry::class)->advance($enquiry, AdmissionEnquiryStatus::Offered, [], $staff);

        $this->assertSame(0, User::query()->where('phone', '+919876543210')->count());
        $this->assertNull($enquiry->converted_user_id);
        $this->assertSame(0, AuditEvent::query()->where('action', AuditAction::AdmissionEnquiryParentProvisioned)->count());
    }
}
