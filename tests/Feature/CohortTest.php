<?php

namespace Tests\Feature;

use App\Actions\Cohort\ChangeCohortMembership;
use App\Actions\Cohort\ChangeProgramParticipation;
use App\Actions\Cohort\SaveProgramBatch;
use App\Actions\Enrollment\ChangeEnrollmentStatus;
use App\Actions\Enrollment\MoveEnrollmentBetweenCampuses;
use App\Enums\AcademicStructureStatus;
use App\Enums\CohortType;
use App\Enums\EnrollmentStatus;
use App\Enums\ParticipationStatus;
use App\Enums\ProgramType;
use App\Exceptions\InvalidValueException;
use App\Models\AcademicCycleSection;
use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Cohort;
use App\Models\Program;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Groups and programmes, and how enrollment changes reach them.
 */
class CohortTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_a_group_holds_students_from_its_own_school(): void
    {
        $this->authorized_user(['create cohort']);
        $cohort = $this->cohort();
        $enrollment = $this->enrollment();

        app(ChangeCohortMembership::class)->addStudent($cohort, $enrollment);

        $this->assertSame(1, $cohort->members()->count());
        $this->assertSame($enrollment->id, $cohort->studentRecords()->firstOrFail()->id);
    }

    public function test_a_student_from_another_school_cannot_join(): void
    {
        $this->authorized_user(['create cohort']);
        $cohort = $this->cohort();
        $stranger = StudentRecord::factory()->create(['school_id' => School::factory()->create()->id]);

        $this->expectException(InvalidValueException::class);

        app(ChangeCohortMembership::class)->addStudent($cohort, $stranger);
    }

    public function test_a_learner_who_left_the_school_cannot_join_a_group(): void
    {
        $this->authorized_user(['create cohort']);
        $cohort = $this->cohort();
        $enrollment = $this->enrollment();
        app(ChangeEnrollmentStatus::class)->change($enrollment, EnrollmentStatus::Withdrawn);

        try {
            app(ChangeCohortMembership::class)->addStudent($cohort, $enrollment->fresh());
            $this->fail('A withdrawn learner joined a group.');
        } catch (InvalidValueException $exception) {
            $this->assertStringContainsString('no longer attends', $exception->getMessage());
        }

        $this->assertSame(0, $cohort->members()->count());
    }

    public function test_a_suspended_learner_stays_eligible_for_a_group(): void
    {
        $this->authorized_user(['create cohort']);
        $cohort = $this->cohort();
        $enrollment = $this->enrollment();
        app(ChangeEnrollmentStatus::class)->change($enrollment, EnrollmentStatus::Suspended);

        app(ChangeCohortMembership::class)->addStudent($cohort, $enrollment->fresh());

        $this->assertSame(1, $cohort->members()->count());
    }

    public function test_a_student_is_added_once(): void
    {
        $this->authorized_user(['create cohort']);
        $cohort = $this->cohort();
        $enrollment = $this->enrollment();
        $action = app(ChangeCohortMembership::class);

        $action->addStudent($cohort, $enrollment);
        $action->addStudent($cohort, $enrollment);

        $this->assertSame(1, $cohort->members()->count());
    }

    public function test_leaving_a_group_keeps_the_record(): void
    {
        $this->authorized_user(['create cohort']);
        $cohort = $this->cohort();
        $action = app(ChangeCohortMembership::class);
        $member = $action->addStudent($cohort, $this->enrollment());

        $action->remove($member);

        $this->assertSame(1, $cohort->members()->count());
        $this->assertSame(0, $cohort->members()->current()->count());
        $this->assertFalse($member->fresh()->isHeldOn());
    }

    public function test_a_watchlist_is_private_by_itself(): void
    {
        $this->authorized_user(['read cohort']);
        $watchlist = $this->cohort(['name' => 'Attendance watchlist', 'type' => CohortType::Watchlist]);

        $this->assertTrue($watchlist->is_restricted);
        $this->assertFalse(Gate::forUser(auth()->user())->allows('view', $watchlist));

        $this->authorized_user(['read cohort', 'read restricted cohort']);

        $this->assertTrue(Gate::forUser(auth()->user())->allows('view', $watchlist->fresh()));
    }

    public function test_another_school_never_reads_the_group(): void
    {
        $this->authorized_user(['read cohort']);
        $cohort = $this->cohort();

        $this->authorized_user(['read cohort', 'read restricted cohort'], School::factory()->create());

        $this->assertFalse(Gate::forUser(auth()->user())->allows('view', $cohort));
    }

    public function test_a_student_joins_a_programme_without_touching_enrollment(): void
    {
        $this->authorized_user(['create program']);
        $program = $this->program();
        $enrollment = $this->enrollment();

        $place = app(ChangeProgramParticipation::class)->join($program, $enrollment, schedule: 'Wednesday afternoons');

        $this->assertSame(ParticipationStatus::Requested, $place->status);
        $this->assertSame('Wednesday afternoons', $place->schedule);
        $this->assertSame(EnrollmentStatus::Active, $enrollment->fresh()->status);
    }

    public function test_a_closed_programme_takes_nobody(): void
    {
        $this->authorized_user(['create program']);
        $program = $this->program(['is_active' => false]);

        $this->expectException(InvalidValueException::class);

        app(ChangeProgramParticipation::class)->join($program, $this->enrollment());
    }

    public function test_a_place_moves_through_its_states(): void
    {
        $this->authorized_user(['create program']);
        $action = app(ChangeProgramParticipation::class);
        $place = $action->join($this->program(), $this->enrollment());

        $action->changeStatus($place, ParticipationStatus::Active);
        $action->changeStatus($place, ParticipationStatus::Completed, note: 'Finished the year');

        $this->assertSame(ParticipationStatus::Completed, $place->fresh()->status);
        $this->assertNotNull($place->fresh()->ends_on);
    }

    public function test_a_finished_place_cannot_go_back(): void
    {
        $this->authorized_user(['create program']);
        $action = app(ChangeProgramParticipation::class);
        $place = $action->join($this->program(), $this->enrollment());
        $action->changeStatus($place, ParticipationStatus::Active);
        $action->changeStatus($place, ParticipationStatus::Completed);

        $this->expectException(InvalidValueException::class);

        $action->changeStatus($place, ParticipationStatus::Active);
    }

    public function test_a_student_holds_one_place_in_a_programme(): void
    {
        $this->authorized_user(['create program']);
        $program = $this->program();
        $enrollment = $this->enrollment();
        $action = app(ChangeProgramParticipation::class);

        $first = $action->join($program, $enrollment);
        $second = $action->join($program, $enrollment);

        $this->assertTrue($first->wasRecentlyCreated);
        $this->assertFalse($second->wasRecentlyCreated);
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $program->participations()->count());
    }

    public function test_a_learner_who_moves_campus_leaves_the_old_campus_clubs(): void
    {
        $this->authorized_user(['create program']);
        $source = $this->workingSchool();
        $destination = School::factory()->create(['organization_id' => $source->organization_id]);
        $enrollment = $this->enrollment();
        $action = app(ChangeProgramParticipation::class);
        $active = $action->join($this->program(), $enrollment);
        $action->changeStatus($active, ParticipationStatus::Active);
        $requested = $action->join($this->program(), $enrollment);
        $member = app(ChangeCohortMembership::class)->addStudent($this->cohort(), $enrollment);

        app(MoveEnrollmentBetweenCampuses::class)->move($enrollment, AcademicCycleSection::factory()->create([
            'school_id' => $destination->id,
            'academic_year_id' => AcademicYear::factory()->create(['school_id' => $destination->id])->id,
            'academic_level_id' => AcademicLevel::factory()->create(['school_id' => $destination->id])->id,
            'status' => AcademicStructureStatus::Active,
        ]));

        $this->assertSame(ParticipationStatus::Withdrawn, $active->fresh()->status);
        $this->assertSame(ParticipationStatus::Withdrawn, $requested->fresh()->status);
        $this->assertStringContainsString('Moved to', $active->fresh()->note);
        $this->assertNotNull($member->fresh()->left_on);

        $this->expectExceptionMessage('A student can only join a programme in their own school.');

        $action->changeStatus($active->fresh(), ParticipationStatus::Active);
    }

    public function test_a_learner_who_leaves_the_school_leaves_its_clubs(): void
    {
        $this->authorized_user(['create program']);
        $enrollment = $this->enrollment();
        $action = app(ChangeProgramParticipation::class);
        $place = $action->join($this->program(), $enrollment);
        $action->changeStatus($place, ParticipationStatus::Active);
        $finished = $action->join($this->program(), $enrollment);
        $action->changeStatus($finished, ParticipationStatus::Active);
        $action->changeStatus($finished, ParticipationStatus::Completed);

        $member = app(ChangeCohortMembership::class)->addStudent($this->cohort(), $enrollment);

        app(ChangeEnrollmentStatus::class)->change($enrollment, EnrollmentStatus::Withdrawn);

        $this->assertSame(ParticipationStatus::Withdrawn, $place->fresh()->status);
        $this->assertSame(ParticipationStatus::Completed, $finished->fresh()->status);
        $this->assertNotNull($member->fresh()->left_on);
    }

    public function test_a_graduate_finishes_their_clubs_and_keeps_their_class(): void
    {
        $this->authorized_user(['create program']);
        $enrollment = $this->enrollment();
        $action = app(ChangeProgramParticipation::class);
        $active = $action->join($this->program(), $enrollment);
        $action->changeStatus($active, ParticipationStatus::Active);
        $requested = $action->join($this->program(), $enrollment);
        $member = app(ChangeCohortMembership::class)->addStudent($this->cohort(), $enrollment);

        app(ChangeEnrollmentStatus::class)->graduate($enrollment);

        $this->assertSame(ParticipationStatus::Completed, $active->fresh()->status);
        $this->assertSame(ParticipationStatus::Withdrawn, $requested->fresh()->status);
        $this->assertNull($member->fresh()->left_on);
    }

    /**
     * Make a group in the working school.
     *
     * @param  array<string, mixed>  $values
     */
    private function cohort(array $values = []): Cohort
    {
        return Cohort::create($values + [
            'school_id' => $this->workingSchool()->id,
            'name' => 'Class of '.fake()->unique()->numberBetween(2030, 2999),
            'type' => CohortType::GraduationYear,
        ]);
    }

    /**
     * Make a programme in the working school.
     *
     * @param  array<string, mixed>  $values
     */
    private function program(array $values = []): Program
    {
        $program = Program::create($values + [
            'school_id' => $this->workingSchool()->id,
            'name' => 'Chess club '.fake()->unique()->numberBetween(1, 9999),
            'type' => ProgramType::Enrichment,
        ]);

        app(SaveProgramBatch::class)->ensureDefault(
            $program,
            auth()->user() ?? User::factory()->create(),
        );

        return $program->fresh(['batches']) ?? $program;
    }

    /**
     * Make an enrollment in the working school.
     */
    private function enrollment(): StudentRecord
    {
        return StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
    }
}
