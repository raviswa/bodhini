<?php

namespace Tests\Feature\Offerings;

use App\Actions\Cohort\ChangeProgramParticipation;
use App\Actions\Offerings\SetOrganizationOfferings;
use App\Enums\Offering;
use App\Enums\ParticipationStatus;
use App\Livewire\CreateStudentForm;
use App\Models\Organization;
use App\Models\Program;
use App\Models\ProgramBatch;
use App\Models\ProgramParticipation;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Enrichment-only campuses admit into a programme batch without a section.
 */
class EnrolmentSpineTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;
    use WithFaker;

    public function test_enrichment_only_admit_joins_an_active_primary_batch(): void
    {
        [$campus, $batch] = $this->enrichmentCampusWithBatch();
        $this->authorized_user(['create student', 'read student'], $campus);

        $email = $this->faker()->unique()->freeEmail();

        Livewire::test(CreateStudentForm::class)
            ->assertSet('sectionsEnabled', false)
            ->set('name', 'Asha Rao')
            ->set('email', $email)
            ->set('gender', 'Female')
            ->set('birthday', '2012-06-15')
            ->set('admissionDate', school_today()->toDateString())
            ->set('programId', (string) $batch->program_id)
            ->set('programBatchId', (string) $batch->id)
            ->dispatch('country-updated', country: 'India')
            ->dispatch('state-updated', state: 'Tamil Nadu')
            ->call('save')
            ->assertHasNoErrors();

        $student = User::query()->where('email', $email)->sole();
        $enrollment = StudentRecord::query()->where('user_id', $student->id)->sole();

        $this->assertNull($enrollment->academic_cycle_section_id);

        $place = ProgramParticipation::query()
            ->where('student_record_id', $enrollment->id)
            ->sole();

        $this->assertSame(ParticipationStatus::Active, $place->status);
        $this->assertTrue($place->is_primary);
        $this->assertSame($batch->id, $place->program_batch_id);
    }

    public function test_ending_the_primary_place_promotes_the_next_active_one(): void
    {
        [$campus, $firstBatch] = $this->enrichmentCampusWithBatch('Morning');
        $secondProgram = Program::factory()->enrichment()->create([
            'school_id' => $campus->id,
            'name' => 'Evening club',
        ]);
        $secondBatch = ProgramBatch::factory()->create([
            'school_id' => $campus->id,
            'program_id' => $secondProgram->id,
            'name' => 'Evening',
        ]);

        $this->authorized_user(['create student'], $campus);
        $actor = auth()->user();
        $enrollment = StudentRecord::factory()->create([
            'school_id' => $campus->id,
            'academic_cycle_section_id' => null,
        ]);

        $participations = app(ChangeProgramParticipation::class);
        $first = $participations->join($firstBatch->program, $enrollment, actor: $actor, batch: $firstBatch, activate: true);
        $second = $participations->join($secondProgram, $enrollment, actor: $actor, batch: $secondBatch, activate: true);

        $this->assertTrue($first->fresh()->is_primary);
        $this->assertFalse($second->fresh()->is_primary);

        $participations->changeStatus($first, ParticipationStatus::Completed, actor: $actor);

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
    }

    /**
     * @return array{0: School, 1: ProgramBatch}
     */
    private function enrichmentCampusWithBatch(string $batchName = 'Morning'): array
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        app(SetOrganizationOfferings::class)->set($organization, [Offering::Enrichment]);

        $program = Program::factory()->enrichment()->create([
            'school_id' => $campus->id,
            'name' => 'Chess',
        ]);
        $batch = ProgramBatch::factory()->create([
            'school_id' => $campus->id,
            'program_id' => $program->id,
            'name' => $batchName,
        ]);

        return [$campus, $batch];
    }
}
