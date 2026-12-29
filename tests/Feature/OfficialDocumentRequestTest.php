<?php

namespace Tests\Feature;

use App\Actions\Documents\ManageOfficialDocumentRequest;
use App\Enums\AuditAction;
use App\Enums\EmploymentType;
use App\Enums\EnrollmentStatus;
use App\Enums\Feature;
use App\Enums\OfficialDocumentRequestStatus as Status;
use App\Enums\OfficialDocumentTemplate as Template;
use App\Enums\PortalArea;
use App\Livewire\ExperienceCertificateForm;
use App\Livewire\OfficialDocumentForm;
use App\Livewire\OfficialDocumentRequestDetails;
use App\Livewire\OfficialDocumentRequestInbox;
use App\Livewire\OfficialDocumentRequests;
use App\Models\OfficialDocumentRequest;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Models\User;
use App\Notifications\OfficialDocumentNotification;
use App\Notifications\OfficialDocumentRequestNotification;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class OfficialDocumentRequestTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_a_guardian_requests_a_document_from_the_portal(): void
    {
        Notification::fake();
        $this->workingSchool()->update(['email' => 'office@example.test']);
        $enrollment = $this->learner();
        $guardian = $this->guardianOf($enrollment);

        $this->actingAs($guardian)
            ->get(route('portal.documents.index', $enrollment))
            ->assertOk()
            ->assertSeeLivewire(OfficialDocumentRequests::class)
            ->assertSee('Request a certificate or letter');

        Livewire::test(OfficialDocumentRequests::class, ['studentRecord' => $enrollment])
            ->assertSet('template', Template::BonafideCertificate->value)
            ->set('purpose', 'Passport application')
            ->call('send')
            ->assertHasNoErrors()
            ->assertDispatched('status-message', type: 'success')
            ->assertSet('purpose', '')
            ->assertSee('Passport application')
            ->assertSee('Waiting for the school')
            ->call('send')
            ->assertHasErrors(['template']);

        $request = OfficialDocumentRequest::sole();
        $this->assertSame($guardian->id, $request->requested_by);
        $this->assertSame($enrollment->user_id, $request->subject_user_id);
        $this->assertSame($enrollment->id, $request->student_record_id);
        $this->assertSame($enrollment->school_id, $request->school_id);
        $this->assertSame(Status::Pending, $request->status);

        Notification::assertSentOnDemand(OfficialDocumentRequestNotification::class, fn (OfficialDocumentRequestNotification $notice, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'office@example.test'
            && $notice->toMail($notifiable)->actionUrl === route('document-requests.show', $request));
        $this->assertDatabaseHas('audit_events', ['action' => AuditAction::OfficialDocumentRequestChanged->value]);
    }

    public function test_a_family_cannot_request_staff_letters_or_another_childs_documents(): void
    {
        $enrollment = $this->learner();
        $other = $this->learner();
        $this->actingAs($this->guardianOf($enrollment));

        Livewire::test(OfficialDocumentRequests::class, ['studentRecord' => $enrollment])
            ->set('template', Template::SalaryCertificate->value)
            ->call('send')
            ->assertHasErrors(['template']);

        Livewire::test(OfficialDocumentRequests::class, ['studentRecord' => $other])->assertForbidden();
        $this->assertSame(0, OfficialDocumentRequest::query()->count());
    }

    public function test_a_closed_documents_area_takes_no_requests(): void
    {
        $enrollment = $this->learner();
        $this->actingAs($this->guardianOf($enrollment));
        features()->enable(Feature::Portal, config: [PortalArea::Documents->value => false]);

        Livewire::test(OfficialDocumentRequests::class, ['studentRecord' => $enrollment])->assertNotFound();
        $this->assertSame(0, OfficialDocumentRequest::query()->count());
    }

    public function test_a_graduate_is_not_offered_a_bonafide_certificate(): void
    {
        $enrollment = $this->learner();
        $enrollment->update(['status' => EnrollmentStatus::Graduated]);
        $this->actingAs($this->guardianOf($enrollment));

        Livewire::test(OfficialDocumentRequests::class, ['studentRecord' => $enrollment->fresh()])
            ->assertSet('template', Template::FeeCertificate->value)
            ->assertDontSeeHtml('value="'.Template::BonafideCertificate->value.'"');
    }

    public function test_staff_request_their_own_letters(): void
    {
        $staff = $this->staff();
        $member = $this->actingAsMemberOf($this->workingSchool(), $staff);

        $member->get(route('my-documents.index'))
            ->assertOk()
            ->assertSeeLivewire(OfficialDocumentRequests::class)
            ->assertSee(route('my-documents.index'));
        $member->get(route('document-requests.index'))->assertForbidden();

        Livewire::test(OfficialDocumentRequests::class)
            ->assertSet('template', Template::ExperienceCertificate->value)
            ->assertDontSeeHtml('value="'.Template::InternshipCertificate->value.'"')
            ->set('template', Template::InternshipCertificate->value)
            ->call('send')
            ->assertHasErrors(['template'])
            ->set('template', Template::SalaryCertificate->value)
            ->call('send')
            ->assertHasNoErrors();

        $request = OfficialDocumentRequest::sole();
        $this->assertSame($staff->id, $request->subject_user_id);
        $this->assertNull($request->student_record_id);
        $this->assertNull($request->purpose);
    }

    public function test_an_intern_can_request_an_internship_certificate(): void
    {
        $intern = $this->staff(EmploymentType::Intern);
        $this->actingAsMemberOf($this->workingSchool(), $intern);

        Livewire::test(OfficialDocumentRequests::class)
            ->set('template', Template::InternshipCertificate->value)
            ->call('send')
            ->assertHasNoErrors();

        $this->assertSame(Template::InternshipCertificate, OfficialDocumentRequest::sole()->template);
    }

    public function test_people_who_are_not_staff_cannot_request_staff_letters(): void
    {
        $this->unauthorized_user()->get(route('my-documents.index'))->assertForbidden();
        Livewire::test(OfficialDocumentRequests::class)->assertForbidden();
    }

    public function test_the_requester_can_take_back_only_their_own_open_request(): void
    {
        $enrollment = $this->learner();
        $guardian = $this->guardianOf($enrollment);
        $own = $this->familyRequest($guardian, $enrollment);
        $learnersOwn = $this->familyRequest($enrollment->user, $enrollment);
        $this->actingAs($guardian);

        Livewire::test(OfficialDocumentRequests::class, ['studentRecord' => $enrollment])
            ->call('withdraw', $own->id)
            ->assertDispatched('status-message', type: 'success', message: 'Request taken back.')
            ->call('withdraw', $own->id)
            ->assertDispatched('status-message', type: 'danger', message: 'This request is already closed.')
            ->call('withdraw', $learnersOwn->id)
            ->assertNotFound();

        $this->assertSame(Status::Cancelled, $own->fresh()->status);
        $this->assertSame(Status::Pending, $learnersOwn->fresh()->status);
    }

    public function test_the_school_sees_staff_and_family_requests_in_one_list(): void
    {
        $enrollment = $this->learner();
        $family = $this->familyRequest($this->guardianOf($enrollment), $enrollment);
        $staff = app(ManageOfficialDocumentRequest::class)->requestAsStaff($this->staff(), Template::ExperienceCertificate);
        $office = $this->authorized_user(['update student', 'update teacher']);

        $office->get(route('document-requests.index'))
            ->assertOk()
            ->assertSee(route('document-requests.show', $family))
            ->assertSee(route('document-requests.show', $staff));

        $office->get(route('document-requests.show', $family))->assertOk()->assertSeeLivewire(OfficialDocumentForm::class);
        $office->get(route('document-requests.show', $staff))->assertOk()->assertSeeLivewire(ExperienceCertificateForm::class);

        $family->update(['status' => Status::Cancelled]);

        Livewire::test(OfficialDocumentRequestInbox::class)
            ->assertDontSee(route('document-requests.show', $family))
            ->set('status', 'all')
            ->assertSee(route('document-requests.show', $family));
    }

    public function test_the_inbox_only_shows_the_kind_of_request_the_person_handles(): void
    {
        $enrollment = $this->learner();
        $family = $this->familyRequest($this->guardianOf($enrollment), $enrollment);
        $staff = app(ManageOfficialDocumentRequest::class)->requestAsStaff($this->staff(), Template::ExperienceCertificate);
        $office = $this->authorized_user(['update student']);

        $office->get(route('document-requests.index'))
            ->assertOk()
            ->assertSee(route('document-requests.show', $family))
            ->assertDontSee(route('document-requests.show', $staff));
        $office->get(route('document-requests.show', $staff))->assertForbidden();
        Livewire::test(OfficialDocumentRequestDetails::class, ['documentRequest' => $staff])->assertForbidden();
    }

    public function test_emailing_the_requested_document_completes_the_request(): void
    {
        Notification::fake();
        $enrollment = $this->learner();
        $this->guardianOf($enrollment, 'First Guardian');
        $asker = $this->guardianOf($enrollment, 'Second Guardian');
        $request = $this->familyRequest($asker, $enrollment);
        $office = $this->authorized_user(['update student']);

        $form = $this->formFor($request)
            ->assertSet('recipientEmail', $asker->email)
            ->assertSet('recipientName', 'Second Guardian')
            ->assertSet('values.purpose', 'Passport application')
            ->assertSet('values.guardian', 'Second Guardian')
            ->set('reference', 'VSMP/BC/2026/001')
            ->call('generate')
            ->assertHasNoErrors()
            ->assertFileDownloaded();

        $this->assertSame(Status::Pending, $request->fresh()->status);

        $form->call('emailDocument')
            ->assertHasNoErrors()
            ->assertRedirect(route('document-requests.show', $request));

        $request->refresh();
        $this->assertSame(Status::Sent, $request->status);
        $this->assertSame($asker->email, $request->sent_to);
        $this->assertSame('VSMP/BC/2026/001', $request->reference);
        $this->assertSame(auth()->id(), $request->handled_by);
        Notification::assertSentOnDemand(OfficialDocumentNotification::class, fn (OfficialDocumentNotification $notice, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === $asker->email);

        $office->get(route('document-requests.show', $request))
            ->assertOk()
            ->assertSee('VSMP/BC/2026/001')
            ->assertDontSeeLivewire(OfficialDocumentForm::class);
    }

    public function test_a_requested_experience_certificate_is_completed_by_email(): void
    {
        Notification::fake();
        $staff = $this->staff();
        $request = app(ManageOfficialDocumentRequest::class)->requestAsStaff($staff, Template::ExperienceCertificate);
        $this->authorized_user(['update teacher']);

        Livewire::test(ExperienceCertificateForm::class, ['staff' => $staff, 'documentRequestId' => $request->id])
            ->set('toDate', '2025-12-31')
            ->call('emailDocument')
            ->assertHasNoErrors()
            ->assertRedirect(route('document-requests.show', $request));

        $this->assertSame(Status::Sent, $request->fresh()->status);
    }

    public function test_a_request_taken_back_meanwhile_is_not_emailed(): void
    {
        $enrollment = $this->learner();
        $guardian = $this->guardianOf($enrollment);
        $request = $this->familyRequest($guardian, $enrollment);
        Notification::fake();
        $this->authorized_user(['update student']);

        $form = $this->formFor($request);
        app(ManageOfficialDocumentRequest::class)->cancel($request, $guardian);

        $form->call('emailDocument')->assertHasErrors(['recipientEmail']);

        $this->assertSame(Status::Cancelled, $request->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_a_form_cannot_answer_a_request_for_another_document(): void
    {
        $enrollment = $this->learner();
        $request = $this->familyRequest($this->guardianOf($enrollment), $enrollment);
        $this->authorized_user(['update student']);

        Livewire::test(OfficialDocumentForm::class, [
            'person' => $enrollment->user,
            'template' => Template::AdmissionConfirmation->value,
            'documentRequestId' => $request->id,
        ])->assertForbidden();
    }

    public function test_declining_a_request_tells_the_requester_why(): void
    {
        Notification::fake();
        $enrollment = $this->learner();
        $guardian = $this->guardianOf($enrollment);
        $request = $this->familyRequest($guardian, $enrollment);
        $this->authorized_user(['update student']);

        Livewire::test(OfficialDocumentRequestDetails::class, ['documentRequest' => $request])
            ->call('decline')
            ->assertHasErrors(['reason'])
            ->set('reason', 'Please collect it from the office.')
            ->call('decline')
            ->assertHasNoErrors()
            ->assertRedirect(route('document-requests.show', $request));

        $request->refresh();
        $this->assertSame(Status::Declined, $request->status);
        $this->assertSame('Please collect it from the office.', $request->response);
        Notification::assertSentOnDemand(OfficialDocumentRequestNotification::class, fn (OfficialDocumentRequestNotification $notice, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === $guardian->email
            && str_contains($notice->message, 'Please collect it from the office.'));

        $this->actingAs($guardian)
            ->get(route('portal.documents.index', $enrollment))
            ->assertOk()
            ->assertSee('Please collect it from the office.');
    }

    public function test_a_fee_request_waits_for_somebody_who_reads_fees(): void
    {
        $enrollment = $this->learner();
        $request = $this->familyRequest($this->guardianOf($enrollment), $enrollment, Template::FeeCertificate);

        $this->authorized_user(['update student'])
            ->get(route('document-requests.show', $request))
            ->assertOk()
            ->assertSee('You cannot prepare this document.')
            ->assertDontSeeLivewire(OfficialDocumentForm::class);
    }

    public function test_a_graduate_without_membership_can_still_be_sent_a_certificate(): void
    {
        Notification::fake();
        $enrollment = $this->learner();
        $enrollment->update(['status' => EnrollmentStatus::Graduated]);
        $guardian = $this->guardianOf($enrollment);
        $request = $this->familyRequest($guardian, $enrollment->fresh(), Template::TransferCertificate);
        $enrollment->user->schoolMemberships()->delete();
        $this->authorized_user(['update student', 'read fee invoice']);

        $this->formFor($request)
            ->assertSet('values.kind', 'completion')
            ->call('emailDocument')
            ->assertHasNoErrors();

        $this->assertSame(Status::Sent, $request->fresh()->status);
    }

    public function test_requests_of_another_school_stay_out_of_reach(): void
    {
        $home = $this->workingSchool();
        $foreign = OfficialDocumentRequest::factory()->create([
            'student_record_id' => StudentRecord::factory()->create(['school_id' => School::factory()->create()->id])->id,
        ]);
        $this->assertNotSame($home->id, $foreign->school_id);
        $office = $this->authorized_user(['update student', 'update teacher'], $home);

        $office->get(route('document-requests.index'))->assertOk()->assertDontSee(route('document-requests.show', $foreign));
        $office->get(route('document-requests.show', $foreign))->assertForbidden();
        Livewire::test(OfficialDocumentRequestDetails::class, ['documentRequest' => $foreign])->assertForbidden();
    }

    private function formFor(OfficialDocumentRequest $request): Testable
    {
        return Livewire::test(OfficialDocumentForm::class, [
            'person' => $request->subject()->firstOrFail(),
            'template' => $request->template->value,
            'documentRequestId' => $request->id,
        ]);
    }

    private function familyRequest(User $person, StudentRecord $enrollment, Template $template = Template::BonafideCertificate): OfficialDocumentRequest
    {
        return app(ManageOfficialDocumentRequest::class)->requestForLearner($person, $enrollment, $template, 'Passport application');
    }

    private function learner(): StudentRecord
    {
        return StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
    }

    private function guardianOf(StudentRecord $enrollment, string $name = 'Priya Shah'): User
    {
        $guardian = $this->memberOf($this->workingSchool(), User::factory()->create(['name' => $name]));
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id])->students()->attach($enrollment->user_id);

        return $guardian->fresh();
    }

    private function staff(EmploymentType $type = EmploymentType::FullTime): User
    {
        $school = $this->workingSchool();
        $staff = $this->memberOf($school, User::factory()->create(['name' => 'Kavya Raman']));
        $staff->assignRole('teacher');
        StaffProfile::factory()->create([
            'school_id' => $school->id,
            'user_id' => $staff->id,
            'job_title' => 'Teacher',
            'employment_type' => $type,
            'joined_on' => '2025-01-01',
        ]);

        return $staff;
    }
}
