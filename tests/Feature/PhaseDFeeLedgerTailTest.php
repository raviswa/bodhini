<?php

namespace Tests\Feature;

use App\Actions\Cohort\SaveProgramBatch;
use App\Actions\Finance\ChargeProgramFee;
use App\Actions\Finance\SaveProgramFeeDiscountRule;
use App\Actions\Finance\SaveProgramFeeTemplate;
use App\Enums\ParticipationStatus;
use App\Enums\ProgramFeeDiscountRuleKind;
use App\Enums\ProgramFeeKind;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseDFeeLedgerTailTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_discount_rule_reduces_template_charge(): void
    {
        $program = Program::factory()->create(['school_id' => $this->workingSchool()->id]);
        $enrollment = StudentRecord::factory()->create(['school_id' => $program->school_id]);
        $this->authorized_user(['manage programme fee template']);

        $template = app(SaveProgramFeeTemplate::class)->create($program, [
            'name' => 'Monthly',
            'fee_kind' => ProgramFeeKind::RecurringMonthly,
            'amount_paise' => 100_000,
        ], auth()->user());

        app(SaveProgramFeeDiscountRule::class)->create($program, [
            'name' => 'Ten percent',
            'rule_kind' => ProgramFeeDiscountRuleKind::PercentBps,
            'value' => 1000,
        ], auth()->user());

        $batch = $program->batches()->first()
            ?? app(SaveProgramBatch::class)->ensureDefault($program, auth()->user());

        $place = ProgramParticipation::query()->create([
            'school_id' => $program->school_id,
            'program_id' => $program->id,
            'program_batch_id' => $batch->id,
            'student_record_id' => $enrollment->id,
            'status' => ParticipationStatus::Active,
        ]);

        $entry = app(ChargeProgramFee::class)->charge($place, $template, null, auth()->user());

        $this->assertNotNull($entry);
        $this->assertSame(90_000, (int) $entry->amount_paise);
    }

    public function test_session_pack_purchase_creates_balance(): void
    {
        $program = Program::factory()->create(['school_id' => $this->workingSchool()->id]);
        $enrollment = StudentRecord::factory()->create(['school_id' => $program->school_id]);
        $this->authorized_user(['manage programme fee template']);

        $template = app(SaveProgramFeeTemplate::class)->create($program, [
            'name' => '8 sessions',
            'fee_kind' => ProgramFeeKind::SessionPack,
            'amount_paise' => 40_000,
            'sessions_per_pack' => 8,
        ], auth()->user());

        $batch = $program->batches()->first()
            ?? app(SaveProgramBatch::class)->ensureDefault($program, auth()->user());

        $place = ProgramParticipation::query()->create([
            'school_id' => $program->school_id,
            'program_id' => $program->id,
            'program_batch_id' => $batch->id,
            'student_record_id' => $enrollment->id,
            'status' => ParticipationStatus::Active,
        ]);

        app(ChargeProgramFee::class)->charge($place, $template, null, auth()->user());

        $this->assertDatabaseHas('program_participation_session_balances', [
            'program_participation_id' => $place->id,
            'sessions_remaining' => 8,
        ]);
    }
}
