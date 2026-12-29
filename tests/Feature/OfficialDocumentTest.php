<?php

namespace Tests\Feature;

use App\Actions\Finance\PostStudentFeeLedgerEntry;
use App\Enums\AttendanceStatus;
use App\Enums\AuditAction;
use App\Enums\EmploymentType;
use App\Enums\EnrollmentStatus;
use App\Enums\OfficialDocumentTemplate as Template;
use App\Enums\StudentFeeLedgerEntryType;
use App\Livewire\EditTeacherForm;
use App\Livewire\ExperienceCertificateForm;
use App\Livewire\OfficialDocumentForm;
use App\Models\AttendanceRecord;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\StudentPayment;
use App\Models\StudentRecord;
use App\Models\User;
use App\Notifications\OfficialDocumentNotification;
use App\Traits\FeatureTestTrait;
use Brick\Money\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class OfficialDocumentTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_an_experience_certificate_is_emailed_with_the_pdf_attached(): void
    {
        Notification::fake();
        $staff = $this->staff();
        $this->authorized_user(['update teacher']);

        Livewire::test(ExperienceCertificateForm::class, ['staff' => $staff])
            ->assertSet('recipientEmail', $staff->email)
            ->assertSet('emailSubject', 'Experience Certificate for Kavya Raman – '.$this->workingSchool()->name)
            ->set('fromDate', '2024-01-01')
            ->set('toDate', '2025-01-01')
            ->call('emailDocument')
            ->assertHasNoErrors()
            ->assertDispatched('status-message', type: 'success');

        Notification::assertSentOnDemand(OfficialDocumentNotification::class, function (OfficialDocumentNotification $notice, array $channels, AnonymousNotifiable $notifiable) use ($staff): bool {
            $mail = $notice->toMail($notifiable);

            return $notifiable->routes['mail'] === $staff->email
                && $mail->subject === $notice->subject
                && $mail->rawAttachments[0]['name'] === 'Experience-Certificate-kavya-raman.pdf'
                && str_starts_with($mail->rawAttachments[0]['data'], '%PDF');
        });

        $this->assertDatabaseHas('audit_events', ['action' => AuditAction::OfficialDocumentIssued->value]);
    }

    public function test_an_invalid_document_is_not_emailed(): void
    {
        Notification::fake();
        $staff = $this->staff();
        $this->authorized_user(['update teacher']);

        $this->form($staff, Template::SalaryCertificate)
            ->call('emailDocument')
            ->assertHasErrors(['values.gross', 'values.net']);

        $this->form($staff, Template::SalaryCertificate)
            ->set('recipientEmail', 'not-an-email')
            ->call('emailDocument')
            ->assertHasErrors(['recipientEmail']);

        Notification::assertNothingSent();
    }

    public function test_staff_letters_can_be_generated(): void
    {
        $staff = $this->staff();
        $this->authorized_user(['update teacher']);

        $this->form($staff, Template::AppointmentLetter)
            ->set('values.gross', '20000')
            ->assertSee('APPOINTMENT LETTER')
            ->assertSee('Probation period')
            ->assertSee('Notice period')
            ->set('values.kind', 'offer')
            ->assertSee('OFFER LETTER')
            ->call('generate')
            ->assertHasNoErrors()
            ->assertFileDownloaded('Appointment-Letter-kavya-raman.pdf');

        $this->form($staff, Template::SalaryCertificate)
            ->set('values.gross', '20000')
            ->set('values.net', '25000')
            ->call('generate')
            ->assertHasErrors(['values.net'])
            ->set('values.net', '18000')
            ->assertSee(money_text(240000))
            ->call('generate')
            ->assertHasNoErrors()
            ->assertFileDownloaded('Salary-Certificate-kavya-raman.pdf');
    }

    public function test_only_interns_receive_an_internship_certificate(): void
    {
        $regular = $this->staff();
        $intern = $this->staff(EmploymentType::Intern);
        $office = $this->authorized_user(['update teacher']);

        $office->get(route('teachers.documents.index', $regular))
            ->assertOk()
            ->assertSee(route('teachers.experience-certificate', $regular))
            ->assertDontSee(route('teachers.documents.show', [$regular, Template::InternshipCertificate->value]));

        $office->get(route('teachers.documents.index', $intern))
            ->assertOk()
            ->assertSee(route('teachers.documents.show', [$intern, Template::InternshipCertificate->value]));

        $this->form($regular, Template::InternshipCertificate)
            ->call('generate')
            ->assertHasErrors(['document']);

        $this->form($intern, Template::InternshipCertificate)
            ->set('values.to', '2025-06-30')
            ->call('generate')
            ->assertHasErrors(['values.observation'])
            ->set('values.observation', '40')
            ->call('generate')
            ->assertHasNoErrors()
            ->assertFileDownloaded();
    }

    public function test_a_teacher_can_be_marked_as_an_intern(): void
    {
        $staff = $this->staff();
        $this->authorized_user(['update teacher']);

        Livewire::test(EditTeacherForm::class, ['teacher' => $staff])
            ->assertSet('employmentType', EmploymentType::FullTime->value)
            ->set('employmentType', EmploymentType::Intern->value)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(EmploymentType::Intern, $staff->staffProfiles()->sole()->employment_type);
    }

    public function test_every_learner_document_can_be_generated_and_goes_to_the_guardian(): void
    {
        Notification::fake();
        $enrollment = $this->learner();
        $learner = $enrollment->user;
        $guardian = User::factory()->create(['name' => 'Priya Shah']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id])->students()->attach($learner->id);

        $office = $this->authorized_user(['read student', 'update student', 'read fee invoice', 'read attendance']);
        $office->get(route('students.show', $learner))->assertOk()->assertSee(route('students.documents.index', $learner));
        $office->get(route('students.documents.index', $learner))->assertOk();

        foreach (Template::forLearners() as $template) {
            $office->get(route('students.documents.show', [$learner, $template->value]))
                ->assertOk()
                ->assertSeeLivewire(OfficialDocumentForm::class);

            $form = $this->form($learner, $template)->assertSet('recipientEmail', $guardian->email);

            if ($template === Template::AdmissionConfirmation) {
                $form->set('values.starts', '2027-06-01');
            }

            $form->call('generate')->assertHasNoErrors()->assertFileDownloaded();
        }

        $this->form($learner, Template::BonafideCertificate)
            ->assertSee('ward of Priya Shah')
            ->call('emailDocument')
            ->assertHasNoErrors();

        Notification::assertSentOnDemand(OfficialDocumentNotification::class, fn (OfficialDocumentNotification $notice, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === $guardian->email
            && str_contains($notice->message, 'Bonafide Certificate for '.$learner->name));
    }

    public function test_the_fee_certificate_lists_payments_in_the_period(): void
    {
        $enrollment = $this->learner();
        StudentPayment::factory()->create(['school_id' => $enrollment->school_id, 'student_record_id' => $enrollment->id, 'amount' => Money::of(1500, config('app.currency')), 'received_on' => '2025-07-01']);
        StudentPayment::factory()->create(['school_id' => $enrollment->school_id, 'student_record_id' => $enrollment->id, 'amount' => Money::of(900, config('app.currency')), 'received_on' => '2024-07-01']);
        $this->authorized_user(['update student', 'read fee invoice']);

        $this->form($enrollment->user, Template::FeeCertificate)
            ->set('values.period', 'custom')
            ->set('values.from', '2025-06-01')
            ->set('values.to', '2026-03-31')
            ->assertSee('FEE PAID CERTIFICATE')
            ->assertSee(money_text(1500))
            ->assertDontSee(money_text(900));
    }

    public function test_outstanding_fees_block_clearance_certificates(): void
    {
        $enrollment = $this->learner();
        $this->authorized_user(['update student', 'read programme fee ledger']);
        app(PostStudentFeeLedgerEntry::class)->post($enrollment, StudentFeeLedgerEntryType::Charge, 50000, 'Term fee', auth()->user());

        $this->form($enrollment->user, Template::NoDuesCertificate)
            ->assertSee('still outstanding')
            ->call('generate')
            ->assertHasErrors(['document']);

        $this->form($enrollment->user, Template::TransferCertificate)
            ->call('generate')
            ->assertHasErrors(['document']);

        $this->form($enrollment->user, Template::FeeCertificate)
            ->set('values.kind', 'structure')
            ->set('values.from', now()->subDay()->toDateString())
            ->set('values.to', now()->addDay()->toDateString())
            ->assertSee('FEE STRUCTURE CERTIFICATE')
            ->assertSee('Term fee');
    }

    public function test_the_progress_summary_states_attendance(): void
    {
        $enrollment = $this->learner();
        AttendanceRecord::create([
            'school_id' => $enrollment->school_id,
            'student_record_id' => $enrollment->id,
            'academic_year_id' => current_academic_year_id(),
            'academic_period_id' => current_academic_period_id(),
            'attended_on' => now()->subDay()->toDateString(),
            'status' => AttendanceStatus::Present,
        ]);
        $this->authorized_user(['update student', 'read attendance']);

        $this->form($enrollment->user, Template::ProgressSummary)
            ->set('values.from', now()->subWeek()->toDateString())
            ->set('values.to', now()->toDateString())
            ->assertSee('an attendance of 100%');
    }

    public function test_a_bonafide_certificate_needs_a_current_enrollment(): void
    {
        $enrollment = $this->learner();
        $enrollment->update(['status' => EnrollmentStatus::Graduated]);
        $this->authorized_user(['update student', 'read fee invoice']);

        $this->form($enrollment->user, Template::BonafideCertificate)
            ->call('generate')
            ->assertHasErrors(['document']);

        $this->form($enrollment->user, Template::TransferCertificate)
            ->assertSet('values.kind', 'completion');
    }

    public function test_fee_and_attendance_documents_need_their_own_permissions(): void
    {
        $learner = $this->learner()->user;
        $office = $this->authorized_user(['update student']);

        $office->get(route('students.documents.show', [$learner, Template::FeeCertificate->value]))->assertForbidden();
        $office->get(route('students.documents.show', [$learner, Template::ProgressSummary->value]))->assertForbidden();
        $office->get(route('students.documents.show', [$learner, Template::SalaryCertificate->value]))->assertNotFound();
        $office->get(route('students.documents.show', [$learner, 'unknown']))->assertNotFound();
    }

    public function test_readers_cannot_issue_learner_documents(): void
    {
        $learner = $this->learner()->user;
        $reader = $this->authorized_user(['read student']);

        $reader->get(route('students.documents.index', $learner))->assertForbidden();
        $reader->get(route('students.show', $learner))->assertOk()->assertDontSee(route('students.documents.index', $learner));
        $this->form($learner, Template::BonafideCertificate)->assertForbidden();
    }

    public function test_learners_of_another_school_cannot_be_given_documents(): void
    {
        $enrollment = $this->learner();
        $enrollment->update(['school_id' => School::factory()->create()->id]);

        $this->authorized_user(['update student'])
            ->get(route('students.documents.index', $enrollment->user))
            ->assertForbidden();
    }

    private function form(User $person, Template $template): Testable
    {
        return Livewire::test(OfficialDocumentForm::class, ['person' => $person, 'template' => $template->value]);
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

    private function learner(): StudentRecord
    {
        return StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
    }
}
