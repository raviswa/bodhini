<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\Feature;
use App\Enums\ParticipationStatus;
use App\Enums\PortalArea;
use App\Enums\ProgramType;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Learners and guardians read only their own student-facing programme places.
 */
class PortalAcademicActivityTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_a_guardian_sees_their_childs_club_places_without_staff_notes_or_support_programmes(): void
    {
        $school = $this->workingSchool();
        $enrollment = $this->enrollment();
        $club = Program::create([
            'school_id' => $school->id,
            'name' => 'Robotics club',
            'type' => ProgramType::Enrichment,
            'description' => 'Build and program small robots.',
        ]);
        ProgramParticipation::create([
            'school_id' => $school->id,
            'program_id' => $club->id,
            'student_record_id' => $enrollment->id,
            'status' => ParticipationStatus::Active,
            'schedule' => 'Tuesday, 3:30–4:30 PM',
            'note' => 'Staff-only note: check in privately.',
        ]);
        $support = Program::create([
            'school_id' => $school->id,
            'name' => 'Reading intervention',
            'type' => ProgramType::Preschool,
        ]);
        ProgramParticipation::create([
            'school_id' => $school->id,
            'program_id' => $support->id,
            'student_record_id' => $enrollment->id,
            'status' => ParticipationStatus::Active,
        ]);

        $guardian = $this->guardianOf($enrollment);

        $this->actingAs($guardian)
            ->get(route('portal.programmes.index', $enrollment))
            ->assertOk()
            ->assertSee('Robotics club')
            ->assertSee('Taking part')
            ->assertSee('Tuesday, 3:30–4:30 PM')
            ->assertDontSee('Staff-only note')
            ->assertDontSee('Reading intervention');
    }

    public function test_a_person_cannot_read_an_unrelated_enrollment(): void
    {
        $enrollment = $this->enrollment();
        $stranger = $this->memberOf($this->workingSchool());

        $this->actingAs($stranger)
            ->get(route('portal.programmes.index', $enrollment))
            ->assertForbidden();
    }

    public function test_a_learner_cannot_read_an_archived_enrollment(): void
    {
        $enrollment = $this->enrollment();
        $enrollment->update(['status' => EnrollmentStatus::Archived]);

        $this->actingAsMemberOf($this->workingSchool(), $enrollment->user)
            ->get(route('portal.programmes.index', $enrollment))
            ->assertForbidden();
    }

    public function test_a_withdrawn_learner_still_reads_their_records(): void
    {
        $enrollment = $this->enrollment();
        $enrollment->update(['status' => EnrollmentStatus::Withdrawn]);

        $this->actingAsMemberOf($this->workingSchool(), $enrollment->user)
            ->get(route('portal.programmes.index', $enrollment))
            ->assertOk();
    }

    public function test_a_suspended_learner_still_reads_their_enrollment(): void
    {
        $enrollment = $this->enrollment();
        $enrollment->update(['status' => EnrollmentStatus::Suspended]);

        $this->actingAsMemberOf($this->workingSchool(), $enrollment->user)
            ->get(route('portal.programmes.index', $enrollment))
            ->assertOk();
    }

    public function test_the_school_can_close_each_activity_portal_area_and_module(): void
    {
        $school = $this->workingSchool();
        $enrollment = $this->enrollment();

        features()->enable(Feature::Portal, $school->id, config: [
            PortalArea::Programmes->value => false,
        ]);

        $this->actingAs($enrollment->user)
            ->get(route('portal.programmes.index', $enrollment))
            ->assertNotFound();

        features()->enable(Feature::Portal, $school->id, config: [
            PortalArea::Programmes->value => true,
        ]);
        features()->disable(Feature::Programmes, $school->id);

        $this->get(route('portal.programmes.index', $enrollment))->assertNotFound();
    }

    private function enrollment(): StudentRecord
    {
        return StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
    }

    private function guardianOf(StudentRecord $enrollment): User
    {
        $guardian = $this->memberOf($this->workingSchool());
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        $guardian->refresh()->parentRecord->students()->syncWithoutDetaching($enrollment->user);

        return $guardian->fresh();
    }
}
