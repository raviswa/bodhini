<?php

namespace Tests\Feature;

use App\Actions\Cohort\AssignProgramBatchInstructor;
use App\Actions\Cohort\ChangeProgramParticipation;
use App\Actions\Cohort\ManageProgramBatchWaitlist;
use App\Actions\Cohort\SaveProgram;
use App\Actions\Cohort\SaveProgramBatch;
use App\Actions\Cohort\SaveProgramSession;
use App\Enums\EmploymentType;
use App\Enums\Feature;
use App\Enums\ParticipationStatus;
use App\Enums\ProgramBatchInstructorRole;
use App\Enums\ProgramBatchWaitlistStatus;
use App\Enums\ProgramType;
use App\Exceptions\InvalidValueException;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Programmes\ProgrammeTypeAvailability;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramBatchTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_creating_a_programme_opens_a_default_batch(): void
    {
        $this->authorized_user(['create program']);
        $program = app(SaveProgram::class)->create([
            'name' => 'Morning preschool',
            'type' => ProgramType::Preschool->value,
            'description' => null,
        ], auth()->user());

        $this->assertDatabaseHas('program_batches', [
            'program_id' => $program->id,
            'name' => 'Default',
        ]);
    }

    public function test_a_full_batch_waitlists_and_promotes_when_a_seat_opens(): void
    {
        $this->authorized_user(['update program']);
        $actor = auth()->user();
        $program = $this->program();
        $batch = app(SaveProgramBatch::class)->create($program, [
            'name' => 'Batch A',
            'capacity' => 1,
        ], $actor);

        $first = StudentRecord::factory()->create(['school_id' => $program->school_id]);
        $second = StudentRecord::factory()->create(['school_id' => $program->school_id]);

        app(ChangeProgramParticipation::class)->join($program, $first, batch: $batch, actor: $actor);

        try {
            app(ChangeProgramParticipation::class)->join($program, $second, batch: $batch, actor: $actor);
            $this->fail('Expected the full batch to refuse a direct join.');
        } catch (InvalidValueException $exception) {
            $this->assertStringContainsString('waitlist', $exception->getMessage());
        }

        $this->assertDatabaseHas('program_batch_waitlist_entries', [
            'program_batch_id' => $batch->id,
            'student_record_id' => $second->id,
            'status' => ProgramBatchWaitlistStatus::Pending->value,
        ]);

        $place = ProgramParticipation::query()
            ->where('program_batch_id', $batch->id)
            ->where('student_record_id', $first->id)
            ->sole();

        app(ChangeProgramParticipation::class)->changeStatus(
            $place,
            ParticipationStatus::Withdrawn,
            actor: $actor,
        );

        $this->assertDatabaseHas('program_participations', [
            'program_batch_id' => $batch->id,
            'student_record_id' => $second->id,
            'status' => ParticipationStatus::Requested->value,
        ]);
        $this->assertDatabaseHas('program_batch_waitlist_entries', [
            'program_batch_id' => $batch->id,
            'student_record_id' => $second->id,
            'status' => ProgramBatchWaitlistStatus::Promoted->value,
        ]);
    }

    public function test_overlapping_batch_sessions_refuse_a_second_place(): void
    {
        $this->authorized_user(['update program']);
        $actor = auth()->user();
        $schoolId = $this->workingSchool()->id;
        $student = StudentRecord::factory()->create(['school_id' => $schoolId]);

        $morning = $this->program(['name' => 'Preschool', 'type' => ProgramType::Preschool]);
        $evening = $this->program(['name' => 'Dance', 'type' => ProgramType::Enrichment]);
        $morningBatch = $morning->batches()->firstOrFail();
        $eveningBatch = $evening->batches()->firstOrFail();

        $sessions = app(SaveProgramSession::class);
        $sessions->create($morningBatch, [
            'weekday' => null,
            'starts_at' => '09:00:00',
            'ends_at' => '12:00:00',
        ], $actor);
        $sessions->create($eveningBatch, [
            'weekday' => null,
            'starts_at' => '10:00:00',
            'ends_at' => '11:00:00',
        ], $actor);

        app(ChangeProgramParticipation::class)->join($morning, $student, batch: $morningBatch, actor: $actor);

        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('overlaps');
        app(ChangeProgramParticipation::class)->join($evening, $student, batch: $eveningBatch, actor: $actor);
    }

    public function test_visiting_instructors_can_be_assigned_to_a_batch(): void
    {
        $this->assertContains(EmploymentType::Visiting, EmploymentType::cases());

        $this->authorized_user(['update program']);
        $actor = auth()->user();
        $program = $this->program();
        $batch = $program->batches()->firstOrFail();
        $instructor = $this->memberOf($this->workingSchool(), User::factory()->create(['name' => 'Visiting Coach']));

        $row = app(AssignProgramBatchInstructor::class)->assign(
            $batch,
            $instructor,
            ProgramBatchInstructorRole::Lead,
            $actor,
        );

        $this->assertDatabaseHas('program_batch_instructors', [
            'id' => $row->id,
            'program_batch_id' => $batch->id,
            'user_id' => $instructor->id,
            'role' => ProgramBatchInstructorRole::Lead->value,
        ]);
    }

    public function test_programme_type_toggles_hide_day_programme_kinds(): void
    {
        features()->enable(Feature::Programmes, config: [
            'enabled_types' => [ProgramType::Enrichment->value, ProgramType::Tuition->value],
        ]);

        $availability = app(ProgrammeTypeAvailability::class);

        $this->assertFalse($availability->dayProgrammesVisible());
        $this->assertTrue($availability->enrichmentProgrammesVisible());
        $this->assertFalse($availability->allows(ProgramType::Preschool));
        $this->assertTrue($availability->allows(ProgramType::Enrichment));
    }

    public function test_waitlist_promote_next_is_a_no_op_when_empty(): void
    {
        $this->authorized_user(['update program']);
        $program = $this->program();
        $batch = $program->batches()->firstOrFail();

        $this->assertNull(app(ManageProgramBatchWaitlist::class)->promoteNext($batch, auth()->user()));
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function program(array $values = []): Program
    {
        $program = Program::query()->create($values + [
            'school_id' => $this->workingSchool()->id,
            'name' => 'Programme '.fake()->unique()->numberBetween(1, 9999),
            'type' => ProgramType::Enrichment,
            'is_active' => true,
        ]);

        app(SaveProgramBatch::class)->ensureDefault(
            $program,
            auth()->user() ?? User::factory()->create(),
        );

        return $program->fresh(['batches']) ?? $program;
    }
}
