<?php

namespace Tests\Feature;

use App\Actions\School\EndSchoolMembership;
use App\Enums\AcademicStructureStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\Role;
use App\Livewire\CreateStudentForm;
use App\Livewire\EditStudentForm;
use App\Livewire\ListStudentsTable;
use App\Livewire\ShowUserProfile;
use App\Models\AcademicCycleSection;
use App\Models\AcademicLevel;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;
    use WithFaker;

    // test view all students cannot be accessed by unauthorised users

    public function test_view_all_students_cannot_be_accessed_by_unauthorised_users()
    {
        $this->unauthorized_user()->get('dashboard/students/')->assertForbidden();
    }

    // test view all students can be accessed by authorised users

    public function test_view_all_students_can_be_accessed_by_authorised_users()
    {
        $this->authorized_user(['read student'])->get('dashboard/students')->assertOk();
    }

    public function test_authorized_user_can_open_a_read_only_student_print_view(): void
    {
        $student = StudentRecord::factory()->create();

        $this->authorized_user(['read student'])
            ->get("dashboard/students/{$student->user->id}/print")
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=UTF-8')
            ->assertSee('data-print-button', false)
            ->assertSeeInOrder(['Student record', $student->user->name, 'Personal details', 'Enrollment', 'Parents and guardians', 'Placement history', 'Status history', 'Signature and school stamp'])
            ->assertSee($student->admission_number)
            ->assertDontSee('Change enrollment status')
            ->assertDontSee('Save placement')
            ->assertDontSee('Set password');
    }

    public function test_student_detail_does_not_render_a_blocking_n_plus_one_alert(): void
    {
        $student = StudentRecord::factory()->create();

        $this->authorized_user(['read student', 'update student'])
            ->get("dashboard/students/{$student->user->id}")
            ->assertOk()
            ->assertDontSee('Found the following N+1 queries');
    }

    // test create student cannot be accessed by unauthorised users

    public function test_create_student_cannot_be_accessed_by_unauthorised_users()
    {
        $this->unauthorized_user()->get('dashboard/students/create')->assertForbidden();
    }

    // test create student can be accessed by authorised users

    public function test_create_student_can_be_accessed_by_authorised_users()
    {
        $this->authorized_user(['create student'])->get('dashboard/students/create')->assertOk();
    }

    public function test_create_student_screen_collects_only_required_profile_information(): void
    {
        $this->authorized_user(['create student'])
            ->get('dashboard/students/create')
            ->assertOk()
            ->assertSee('wire:model="name"', false)
            ->assertSee('wire:model="academicCycleSectionId"', false)
            ->assertSee('data-slot="combobox"', false)
            ->assertDontSee('Blood group')
            ->assertDontSee('Religion');
    }

    // test unauthorised users cannot create students

    public function test_admitting_with_no_active_section_points_to_the_sections(): void
    {
        AcademicCycleSection::query()->where('school_id', $this->workingSchool()->id)->update(['status' => AcademicStructureStatus::Draft]);
        $this->authorized_user(['create student', 'read section']);

        Livewire::test(CreateStudentForm::class)
            ->assertSee('none is active yet')
            ->assertSee(route('academic-cycle-sections.index'))
            ->set('name', 'Noah Fischer')
            ->set('email', $this->faker()->unique()->freeEmail())
            ->call('save')
            ->assertHasErrors(['academicCycleSectionId' => 'No section is active this year, so there is nowhere to admit the learner yet.']);
    }

    public function test_admitting_with_no_active_section_hides_the_link_from_someone_who_cannot_read_sections(): void
    {
        AcademicCycleSection::query()->where('school_id', $this->workingSchool()->id)->update(['status' => AcademicStructureStatus::Draft]);
        $this->authorized_user(['create student']);

        Livewire::test(CreateStudentForm::class)
            ->assertSee('none is active yet')
            ->assertDontSee(route('academic-cycle-sections.index'));
    }

    public function test_unauthorised_users_cannot_create_students(): void
    {
        $this->unauthorized_user();

        Livewire::test(CreateStudentForm::class)->assertForbidden();
    }

    // test user can create student

    public function test_authorized_user_can_create_student(): void
    {
        $email = $this->faker()->unique()->freeEmail();
        $this->authorized_user(['create student', 'read student']);
        $section = $this->activeCycleSection();

        $component = $this->admitLearner($email, $section)->assertHasNoErrors();

        $student = User::query()->where('email', $email)->sole();

        $component->assertRedirect(route('students.show', $student));
        $this->assertSame('Nigeria', $student->country);
        $this->assertSame('Lagos', $student->state);
        $this->assertSame($section->id, $student->studentRecord->academic_cycle_section_id);
        $this->assertNotNull($student->studentRecord->admission_number);
    }

    public function test_a_learner_already_enrolled_here_is_not_admitted_again(): void
    {
        $this->authorized_user(['create student']);
        $enrolled = $this->learnerIn($this->activeCycleSection());
        $otherSection = $this->activeCycleSection();

        $this->admitLearner($enrolled->user->email, $otherSection)
            ->assertHasErrors('email')
            ->assertNoRedirect();

        $this->assertNotSame($otherSection->id, $enrolled->fresh()->academic_cycle_section_id);
    }

    public function test_a_learner_enrolled_at_another_school_must_be_transferred(): void
    {
        $this->workingSchool();
        $otherSchool = School::factory()->create();
        $learner = $this->nonMember();
        $learner->forceFill(['email' => $this->faker()->unique()->freeEmail()])->save();
        $this->memberOf($otherSchool, $learner);
        $elsewhere = StudentRecord::factory()->create(['user_id' => $learner->id, 'school_id' => $otherSchool->id]);
        $this->authorized_user(['create student']);

        $this->admitLearner($elsewhere->user->email, $this->activeCycleSection())
            ->assertHasErrors(['email' => 'This learner is enrolled at another school. Ask that school to move or transfer them.']);

        $this->assertSame(0, StudentRecord::query()->where('user_id', $elsewhere->user_id)->where('school_id', $this->workingSchool()->id)->count());
    }

    public function test_a_teacher_at_a_sibling_campus_cannot_be_admitted_as_a_learner(): void
    {
        $sibling = School::factory()->create(['organization_id' => $this->workingSchool()->organization_id]);
        $teacher = $this->teacherAt($sibling);
        $this->authorized_user(['create student']);

        $this->admitLearner($teacher->email, $this->activeCycleSection())
            ->assertHasErrors(['email' => "{$teacher->name} works as staff. A member of staff cannot be admitted as a learner."]);

        $this->assertSame(0, StudentRecord::query()->where('user_id', $teacher->id)->count());
    }

    public function test_a_teacher_who_left_their_school_can_be_admitted_as_a_learner(): void
    {
        $sibling = School::factory()->create(['organization_id' => $this->workingSchool()->organization_id]);
        $teacher = $this->teacherAt($sibling);
        app(EndSchoolMembership::class)->end($teacher, $sibling);
        $this->authorized_user(['create student']);

        $this->admitLearner($teacher->email, $this->activeCycleSection())->assertHasNoErrors();

        $this->assertSame(1, StudentRecord::query()->where('user_id', $teacher->id)->where('school_id', $this->workingSchool()->id)->count());
    }

    public function test_an_admission_number_is_unique_in_the_school(): void
    {
        $this->authorized_user(['create student']);
        $enrolled = $this->learnerIn($this->activeCycleSection());

        $this->admitLearner($this->faker()->unique()->freeEmail(), $this->activeCycleSection(), $enrolled->admission_number)
            ->assertHasErrors('admissionNumber');
    }

    // test edit student cannot be accessed by unauthorised users

    public function test_edit_student_cannot_be_accessed_to_unauthorised_users()
    {
        $student = StudentRecord::factory()->create();
        $this->unauthorized_user()->get('dashboard/students/'.$student->user->id.'/edit')->assertForbidden();
    }

    // test edit student can be accessed by authorised users

    public function test_edit_student_can_be_accessed_by_authorised_users()
    {
        $student = StudentRecord::factory()->create();
        $this->authorized_user(['update student'])->get('dashboard/students/'.$student->user->id.'/edit')->assertOk();
    }

    public function test_unauthorised_users_cannot_update_students(): void
    {
        $student = StudentRecord::factory()->create();
        $this->unauthorized_user();

        Livewire::test(EditStudentForm::class, ['student' => $student->user])->assertForbidden();
    }

    public function test_a_learner_who_moved_away_is_read_but_not_edited_here(): void
    {
        $student = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $newCampus = School::factory()->create(['organization_id' => $this->workingSchool()->organization_id]);
        $student->update(['school_id' => $newCampus->id]);
        $this->authorized_user(['read student', 'update student']);

        $this->assertTrue($student->user->belongsToCurrentSchool());
        $this->get(route('students.show', $student->user))->assertOk();
        $this->get(route('students.edit', $student->user))->assertForbidden();
        Livewire::test(EditStudentForm::class, ['student' => $student->user])->assertForbidden();
    }

    public function test_authorised_users_can_update_students(): void
    {
        $student = StudentRecord::factory()->create();
        $email = $this->faker()->unique()->freeEmail();
        $this->authorized_user(['update student']);

        Livewire::test(EditStudentForm::class, ['student' => $student->user])
            ->set('email', $email)
            ->set('addressLine2', 'Flat 3')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('students.show', $student->user));

        $this->assertSame($email, $student->user->fresh()->email);
        $this->assertSame('Flat 3', $student->user->fresh()->address_line_2);
    }

    public function test_unauthorised_users_cannot_delete_students()
    {
        $student = StudentRecord::factory()->create()->user;
        $this->authorized_user(['read student']);

        Livewire::test(ListStudentsTable::class)
            ->call('deleteStudent', $student->id)
            ->assertForbidden();

        $this->assertNotSoftDeleted($student);
    }

    public function test_authorised_users_can_delete_students()
    {
        $student = StudentRecord::factory()->create()->user;
        $this->authorized_user(['read student', 'delete student']);

        Livewire::test(ListStudentsTable::class)
            ->assertSeeHtml('$wire.call(&quot;deleteStudent&quot;, row.id)')
            ->call('deleteStudent', $student->id)
            ->assertDispatched('status-message', type: 'success');

        $this->assertSoftDeleted($student);
    }

    public function test_a_deleted_student_gives_up_their_seat(): void
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $this->authorized_user(['read student', 'delete student']);

        Livewire::test(ListStudentsTable::class)->call('deleteStudent', $enrollment->user_id);

        $this->assertTrue($enrollment->fresh()->status->isClosed());
    }

    public function test_a_student_removed_from_one_of_two_schools_leaves_this_one(): void
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $this->memberOf(School::factory()->create(), $enrollment->user);
        $this->authorized_user(['read student', 'delete student']);

        Livewire::test(ListStudentsTable::class)->call('deleteStudent', $enrollment->user_id);

        $this->assertNotSoftDeleted($enrollment->user);
        $this->assertTrue($enrollment->fresh()->status->isClosed());
    }

    public function test_a_student_of_another_school_cannot_be_deleted()
    {
        $student = StudentRecord::factory()->create()->user;
        $student->schoolMemberships()->delete();
        $this->memberOf(School::factory()->create(), $student->refresh());
        $this->authorized_user(['read student', 'delete student']);

        Livewire::test(ListStudentsTable::class)->call('deleteStudent', $student->id)->assertNotFound();

        $this->assertNotSoftDeleted($student);
    }

    public function test_the_student_list_hides_bulk_delete_from_somebody_who_cannot_delete(): void
    {
        StudentRecord::factory()->create();
        $this->authorized_user(['read student']);

        Livewire::test(ListStudentsTable::class)
            ->assertDontSee('Delete selected')
            ->assertDontSeeHtml('Select visible rows');
    }

    public function test_the_student_list_offers_bulk_delete_to_somebody_who_can_delete(): void
    {
        StudentRecord::factory()->create();
        $this->authorized_user(['read student', 'delete student']);

        Livewire::test(ListStudentsTable::class)
            ->assertSee('Delete selected')
            ->assertSeeHtml('Select visible rows');
    }

    public function test_authorised_users_can_delete_selected_students(): void
    {
        $first = StudentRecord::factory()->create();
        $second = StudentRecord::factory()->create();
        $kept = StudentRecord::factory()->create();
        $this->authorized_user(['read student', 'delete student']);

        Livewire::test(ListStudentsTable::class)
            ->call('deleteSelectedStudents', [(string) $first->user_id, (string) $second->user_id])
            ->assertDispatched('status-message', type: 'success', message: '2 students were deleted.');

        $this->assertSoftDeleted($first->user);
        $this->assertSoftDeleted($second->user);
        $this->assertTrue($first->fresh()->status->isClosed());
        $this->assertTrue($second->fresh()->status->isClosed());
        $this->assertNotSoftDeleted($kept->user);
        $this->assertFalse($kept->fresh()->status->isClosed());
    }

    public function test_bulk_delete_asks_for_a_student_when_none_are_selected(): void
    {
        $student = StudentRecord::factory()->create()->user;
        $this->authorized_user(['read student', 'delete student']);

        Livewire::test(ListStudentsTable::class)
            ->call('deleteSelectedStudents', [])
            ->assertDispatched('status-message', type: 'danger', message: 'Select at least one student.');

        $this->assertNotSoftDeleted($student);
    }

    public function test_unauthorised_users_cannot_bulk_delete_students(): void
    {
        $student = StudentRecord::factory()->create()->user;
        $this->authorized_user(['read student']);

        Livewire::test(ListStudentsTable::class)
            ->call('deleteSelectedStudents', [$student->id])
            ->assertForbidden();

        $this->assertNotSoftDeleted($student);
    }

    public function test_bulk_delete_refuses_a_student_of_another_school(): void
    {
        $here = StudentRecord::factory()->create()->user;
        $elsewhere = StudentRecord::factory()->create()->user;
        $elsewhere->schoolMemberships()->delete();
        $this->memberOf(School::factory()->create(), $elsewhere->refresh());
        $this->authorized_user(['read student', 'delete student']);

        Livewire::test(ListStudentsTable::class)
            ->call('deleteSelectedStudents', [$here->id, $elsewhere->id])
            ->assertNotFound();

        $this->assertNotSoftDeleted($here);
        $this->assertNotSoftDeleted($elsewhere);
    }

    /**
     * Fill the admission screen and press save.
     */
    /**
     * Make a teacher who belongs to the given school.
     */
    private function teacherAt(School $school): User
    {
        $teacher = $this->memberOf($school);
        $teacher->forceFill(['email' => $this->faker()->unique()->freeEmail()])->save();
        setPermissionsTeamId($school->id);
        $teacher->assignRole(Role::Teacher);
        setPermissionsTeamId($this->workingSchool()->id);

        return $teacher->refresh();
    }

    private function admitLearner(string $email, AcademicCycleSection $section, ?string $admissionNumber = null): Testable
    {
        $component = Livewire::test(CreateStudentForm::class)
            ->set('name', 'Test Student cody')
            ->set('email', $email)
            ->set('gender', 'Male')
            ->set('birthday', '2004-04-22')
            ->set('admissionDate', '2024-09-01')
            ->set('academicCycleSectionId', (string) $section->id);

        $component->dispatch('country-updated', country: 'Nigeria');
        $component->dispatch('state-updated', state: 'Lagos');

        if ($admissionNumber !== null) {
            $component->set('admissionNumber', $admissionNumber);
        }

        return $component->call('save');
    }

    /**
     * Enroll an active learner of the working school in a section.
     */
    private function learnerIn(AcademicCycleSection $section): StudentRecord
    {
        return StudentRecord::factory()->create([
            'school_id' => $section->school_id,
            'academic_cycle_section_id' => $section->id,
        ]);
    }

    /**
     * Get an active cycle section in this year that a student can be placed in.
     */
    private function activeCycleSection(): AcademicCycleSection
    {
        $school = $this->workingSchool();
        $academicLevel = AcademicLevel::query()->where('school_id', $school->id)->first()
            ?? AcademicLevel::factory()->create(['school_id' => $school->id]);

        return AcademicCycleSection::factory()->create([
            'school_id' => $school->id,
            'academic_year_id' => current_academic_year_id(),
            'academic_level_id' => $academicLevel->id,
            'status' => AcademicStructureStatus::Active,
        ]);
    }

    public function test_a_teacher_who_is_also_a_parent_still_reads_every_learner(): void
    {
        $ownChild = StudentRecord::factory()->create();
        $otherLearner = StudentRecord::factory()->create();
        $teacher = $this->personWithRoles(['teacher', 'parent']);
        $teacher->parentRecord()->create(['user_id' => $teacher->id]);
        $teacher->parentRecord->students()->attach($ownChild->user_id);

        $this->get(route('students.show', $otherLearner->user))->assertOk();

        Livewire::test(ListStudentsTable::class)
            ->set('search', $otherLearner->user->name)
            ->assertSee($otherLearner->user->email);
    }

    public function test_a_suspended_learner_stays_on_the_student_list(): void
    {
        $this->authorized_user(['read student']);
        $suspended = StudentRecord::factory()->create(['status' => EnrollmentStatus::Suspended]);
        $withdrawn = StudentRecord::factory()->create(['status' => EnrollmentStatus::Withdrawn]);

        // The list pages by name, so search for each learner to read their row.
        Livewire::test(ListStudentsTable::class)
            ->set('search', $suspended->user->email)
            ->assertSee($suspended->user->email)
            ->assertSee($suspended->admission_number)
            ->set('search', $withdrawn->user->email)
            ->assertDontSee($withdrawn->admission_number);
    }

    public function test_a_parent_only_reads_their_own_children(): void
    {
        $ownChild = StudentRecord::factory()->create();
        $otherLearner = StudentRecord::factory()->create();
        $parent = $this->personWithRoles(['parent']);
        $parent->parentRecord()->create(['user_id' => $parent->id]);
        $parent->parentRecord->students()->attach($ownChild->user_id);

        $this->get(route('students.show', $ownChild->user))->assertOk();
        $this->get(route('students.show', $otherLearner->user))->assertNotFound();

        Livewire::test(ListStudentsTable::class)
            ->assertSee($ownChild->user->email)
            ->set('search', $otherLearner->user->name)
            ->assertDontSee($otherLearner->user->email);
    }

    public function test_a_parent_with_no_linked_learner_is_not_asked_to_add_one(): void
    {
        StudentRecord::factory()->create();
        $parent = $this->personWithRoles(['parent']);
        $parent->parentRecord()->create(['user_id' => $parent->id]);

        Livewire::test(ListStudentsTable::class)
            ->assertSee('Ask the school office to link your children to your account.')
            ->assertDontSee('Add the first student record for this school.');
    }

    /**
     * Sign in as a member of the working school who holds these roles there.
     *
     * @param  array<int, string>  $roles
     */
    private function personWithRoles(array $roles): User
    {
        $school = $this->workingSchool();
        $person = $this->memberOf($school);
        school_context()->set($school, remember: false);
        $person->assignRole($roles);
        $this->actingAsMemberOf($school, $person);

        return $person->refresh();
    }

    public function test_the_old_campus_no_longer_sees_how_to_reach_a_moved_learner(): void
    {
        $office = $this->authorized_user(['read student']);
        $here = $this->workingSchool();
        $sibling = School::factory()->create(['organization_id' => $here->organization_id]);

        $learner = $this->memberOf($sibling, $this->memberOf($here));
        $learner->syncRoles([Role::Student]);
        $learner->forceFill(['email' => 'moved.learner@example.test', 'phone' => '5550147', 'nationality' => 'Ghanaian'])->save();
        $enrollment = StudentRecord::factory()->create(['user_id' => $learner->id, 'school_id' => $here->id, 'status' => EnrollmentStatus::Active]);

        Livewire::test(ShowUserProfile::class, ['user' => $learner])
            ->assertSee('moved.learner@example.test')
            ->assertSee('5550147');

        $enrollment->forceFill(['school_id' => $sibling->id])->save();
        $learner->refresh();

        Livewire::test(ShowUserProfile::class, ['user' => $learner])
            ->assertDontSee('moved.learner@example.test')
            ->assertDontSee('5550147')
            ->assertSee('Ghanaian')
            ->assertSee('That campus holds their contact details.');

        $office->get(route('students.print-profile', $learner))
            ->assertOk()
            ->assertDontSee('moved.learner@example.test')
            ->assertDontSee('5550147')
            ->assertSee('That campus holds their contact details.');
    }
}
