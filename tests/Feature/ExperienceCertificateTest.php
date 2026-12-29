<?php

namespace Tests\Feature;

use App\Enums\ExperienceCertificateRole;
use App\Enums\StaffDesignation;
use App\Enums\StaffStatus;
use App\Livewire\CreateTeacherForm;
use App\Livewire\EditTeacherForm;
use App\Livewire\ExperienceCertificateForm;
use App\Livewire\StaffProfileRecord;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\Staff\ExperienceCertificate;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Livewire\Livewire;
use Tests\TestCase;

class ExperienceCertificateTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;
    use WithFaker;

    public function test_new_staff_are_added_with_a_from_and_to_date(): void
    {
        $email = $this->faker()->unique()->freeEmail();
        $this->authorized_user(['create teacher', 'read teacher']);

        Livewire::test(CreateTeacherForm::class)
            ->assertSet('fromDate', school_today()->toDateString())
            ->set('name', 'Kavya Raman')
            ->set('email', $email)
            ->set('fromDate', '2024-06-01')
            ->set('toDate', '2026-03-31')
            ->call('save')
            ->assertHasNoErrors();

        $profile = User::query()->where('email', $email)->sole()->staffProfiles()->sole();

        $this->assertSame('2024-06-01', $profile->joined_on?->toDateString());
        $this->assertSame('2026-03-31', $profile->last_working_on?->toDateString());
        $this->assertSame(StaffStatus::Active, $profile->status);
    }

    public function test_a_to_date_before_the_from_date_is_refused(): void
    {
        $email = $this->faker()->unique()->freeEmail();
        $this->authorized_user(['create teacher', 'read teacher']);

        Livewire::test(CreateTeacherForm::class)
            ->set('name', 'Kavya Raman')
            ->set('email', $email)
            ->set('fromDate', '2025-06-01')
            ->set('toDate', '2025-05-31')
            ->call('save')
            ->assertHasErrors(['toDate' => 'The to date cannot be before the from date.']);

        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public function test_a_to_date_needs_a_from_date(): void
    {
        $staff = $this->teacher();
        $this->authorized_user(['update teacher']);

        Livewire::test(EditTeacherForm::class, ['teacher' => $staff])
            ->set('fromDate', '')
            ->set('toDate', '2025-05-31')
            ->call('save')
            ->assertHasErrors(['fromDate']);
    }

    public function test_the_dates_of_existing_staff_can_be_changed_and_cleared(): void
    {
        $staff = $this->teacher(['joined_on' => '2023-01-10']);
        $this->authorized_user(['update teacher', 'read teacher']);

        Livewire::test(EditTeacherForm::class, ['teacher' => $staff])
            ->assertSet('fromDate', '2023-01-10')
            ->assertSet('toDate', '')
            ->set('fromDate', '2023-02-01')
            ->set('toDate', '2025-12-31')
            ->call('save')
            ->assertHasNoErrors();

        $profile = $staff->staffProfiles()->sole();
        $this->assertSame('2023-02-01', $profile->joined_on?->toDateString());
        $this->assertSame('2025-12-31', $profile->last_working_on?->toDateString());

        $this->get(route('teachers.show', $staff))
            ->assertOk()
            ->assertSee('1 Feb 2023')
            ->assertSee('31 Dec 2025')
            ->assertSee(route('teachers.documents.index', $staff));

        Livewire::test(EditTeacherForm::class, ['teacher' => $staff->fresh()])
            ->set('toDate', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($profile->fresh()->last_working_on);
    }

    public function test_the_employment_record_keeps_the_from_and_to_date(): void
    {
        $staff = $this->teacher();
        $profile = $staff->staffProfiles()->sole();
        $this->authorized_user(['read staff profile', 'update staff profile']);

        Livewire::test(StaffProfileRecord::class, ['profile' => $profile])
            ->call('startEditingJob')
            ->set('joinedOn', '2022-04-01')
            ->set('lastWorkingOn', '2024-04-01')
            ->call('saveJob')
            ->assertHasNoErrors();

        $profile->refresh();
        $this->assertSame('2022-04-01', $profile->joined_on?->toDateString());
        $this->assertSame('2024-04-01', $profile->last_working_on?->toDateString());
    }

    public function test_the_certificate_page_previews_the_staff_members_employment(): void
    {
        $school = $this->workingSchool();
        $school->update(['name' => 'Vidhya Sadhan Montessori Preschool', 'initials' => 'VSMP', 'city' => 'Chennai', 'postal_code' => '600001', 'address' => '12 Lake Road', 'phone' => '0441234567', 'email' => 'office@example.com']);
        $staff = $this->teacher(['joined_on' => '2024-06-01', 'last_working_on' => '2026-03-31', 'staff_number' => '007']);

        $this->authorized_user(['read teacher', 'update teacher'], $school)
            ->get(route('teachers.experience-certificate', $staff))
            ->assertOk()
            ->assertSeeLivewire(ExperienceCertificateForm::class)
            ->assertSee('EXPERIENCE CERTIFICATE')
            ->assertSee('Ms. Kavya Raman')
            ->assertSee('Vidhya Sadhan Montessori Preschool, Chennai')
            ->assertSee('12 Lake Road, Chennai – 600001')
            ->assertSee('Phone: 0441234567 | Email: office@example.com')
            ->assertSee('VSMP/EC/'.school_today()->format('Y').'/007')
            ->assertSee('01/06/2024')
            ->assertSee('31/03/2026');
    }

    public function test_choosing_a_kind_of_work_swaps_the_responsibilities(): void
    {
        $staff = $this->teacher(['job_title' => StaffDesignation::Caretaker->label()]);
        $this->authorized_user(['update teacher']);

        Livewire::test(ExperienceCertificateForm::class, ['staff' => $staff])
            ->assertSet('role', ExperienceCertificateRole::SupportStaff->value)
            ->assertSet('responsibilities', ExperienceCertificateRole::SupportStaff->responsibilities())
            ->set('role', ExperienceCertificateRole::Administration->value)
            ->assertSet('responsibilities', ExperienceCertificateRole::Administration->responsibilities());
    }

    public function test_generating_downloads_a_pdf_and_saves_the_dates(): void
    {
        $staff = $this->teacher();
        $this->authorized_user(['update teacher']);

        Livewire::test(ExperienceCertificateForm::class, ['staff' => $staff])
            ->set('fromDate', '2024-01-01')
            ->set('toDate', '2025-01-01')
            ->set('signatoryName', 'Anita Iyer')
            ->set('signatoryDesignation', 'Founder')
            ->call('generate')
            ->assertHasNoErrors()
            ->assertFileDownloaded('Experience-Certificate-kavya-raman.pdf');

        $profile = $staff->staffProfiles()->sole();
        $this->assertSame('2024-01-01', $profile->joined_on?->toDateString());
        $this->assertSame('2025-01-01', $profile->last_working_on?->toDateString());
    }

    public function test_a_teacher_without_an_employment_record_gets_one_when_certified(): void
    {
        $staff = $this->memberOf($this->workingSchool());
        $staff->assignRole('teacher');
        $this->authorized_user(['update teacher']);

        Livewire::test(ExperienceCertificateForm::class, ['staff' => $staff])
            ->set('fromDate', '2024-01-01')
            ->set('toDate', '2024-01-01')
            ->call('generate')
            ->assertHasNoErrors();

        $this->assertSame('2024-01-01', $staff->staffProfiles()->sole()->last_working_on?->toDateString());
    }

    public function test_a_certificate_needs_both_dates_in_order(): void
    {
        $staff = $this->teacher();
        $this->authorized_user(['update teacher']);

        Livewire::test(ExperienceCertificateForm::class, ['staff' => $staff])
            ->set('fromDate', '')
            ->set('toDate', '')
            ->call('generate')
            ->assertHasErrors(['fromDate', 'toDate'])
            ->set('fromDate', '2025-01-02')
            ->set('toDate', '2025-01-01')
            ->call('generate')
            ->assertHasErrors(['toDate' => 'The to date cannot be before the from date.']);

        $this->assertNull($staff->staffProfiles()->sole()->last_working_on);
    }

    public function test_somebody_who_left_can_be_certified_from_their_employment_record(): void
    {
        $staff = $this->teacher(['status' => StaffStatus::Left, 'joined_on' => '2024-01-01', 'left_on' => '2025-06-30']);
        $profile = $staff->staffProfiles()->sole();
        $staff->schoolMemberships()->delete();

        $this->authorized_user(['read staff profile', 'update staff profile'])
            ->get(route('staff-profiles.experience-certificate', $profile))
            ->assertOk()
            ->assertSee('30/06/2025');
    }

    public function test_only_staff_managers_can_issue_a_certificate(): void
    {
        $staff = $this->teacher();
        $reader = $this->authorized_user(['read teacher']);

        $reader->get(route('teachers.experience-certificate', $staff))->assertForbidden();
        $reader->get(route('teachers.show', $staff))
            ->assertOk()
            ->assertDontSee(route('teachers.documents.index', $staff));

        Livewire::test(ExperienceCertificateForm::class, ['staff' => $staff])->assertForbidden();
    }

    public function test_staff_cannot_issue_their_own_certificate(): void
    {
        $staff = $this->teacher();
        $this->actingAsMemberOf($this->workingSchool(), $staff);

        Livewire::test(ExperienceCertificateForm::class, ['staff' => $staff])->assertForbidden();
    }

    public function test_a_person_who_is_not_staff_cannot_be_certified(): void
    {
        $person = $this->memberOf($this->workingSchool());

        $this->authorized_user(['update teacher'])
            ->get(route('teachers.experience-certificate', $person))
            ->assertNotFound();
    }

    public function test_staff_of_another_school_cannot_be_certified_here(): void
    {
        $otherSchool = School::factory()->create();
        $staff = $this->nonMember();
        $this->memberOf($otherSchool, $staff);
        StaffProfile::factory()->create(['school_id' => $otherSchool->id, 'user_id' => $staff->id]);

        $office = $this->authorized_user(['update teacher', 'update staff profile']);
        $office->get(route('teachers.experience-certificate', $staff))->assertForbidden();

        Livewire::test(ExperienceCertificateForm::class, ['staff' => $staff])->assertForbidden();
    }

    public function test_the_certificate_renders_as_a_pdf(): void
    {
        $staff = $this->teacher();
        $certificates = app(ExperienceCertificate::class);

        $certificate = $certificates->present($this->workingSchool(), $staff, [
            'title' => '',
            'designation' => 'Montessori Directress',
            'from_date' => '2024-06-01',
            'to_date' => '2026-03-31',
            'responsibilities' => 'guiding children.',
            'reference' => 'VSMP/EC/2026/001',
            'issued_on' => '2026-04-01',
            'signatory_name' => 'Anita Iyer',
            'signatory_designation' => 'Principal',
        ]);

        $this->assertSame('Kavya Raman', $certificate['employee']);
        $this->assertSame('guiding children', $certificate['responsibilities']);
        $this->assertSame('01/04/2026', $certificate['issuedOn']);
        $this->assertStringStartsWith('%PDF', $certificates->pdf($certificate));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function teacher(array $attributes = []): User
    {
        $school = $this->workingSchool();
        $staff = $this->memberOf($school, User::factory()->create(['name' => 'Kavya Raman', 'gender' => 'Female']));
        $staff->assignRole('teacher');

        StaffProfile::factory()->create([
            'school_id' => $school->id,
            'user_id' => $staff->id,
            'job_title' => StaffDesignation::Teacher->label(),
            ...$attributes,
        ]);

        return $staff;
    }
}
