<?php

namespace Tests\Feature;

use App\Actions\Finance\PostRecurringProgrammeFees;
use App\Actions\Finance\SaveProgramFeeTemplate;
use App\Enums\ParticipationStatus;
use App\Enums\ProgramFeeKind;
use App\Livewire\StudentProgrammeFees;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use App\Services\Finance\StudentFeeBalance;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class PhaseDFeeLedgerScreenTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_student_profile_shows_programme_fees_section(): void
    {
        $student = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id])->user;

        $this->authorized_user(['read student', 'read programme fee ledger'])
            ->get(route('students.show', $student))
            ->assertOk()
            ->assertSee('Programme fees')
            ->assertSee('Balance owed');
    }

    public function test_staff_can_record_a_payment_from_the_student_screen(): void
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $student = $enrollment->user;

        $this->authorized_user([
            'read student',
            'read programme fee ledger',
            'record programme fee payment',
        ]);

        Livewire::test(StudentProgrammeFees::class, ['student' => $student])
            ->call('openPayment')
            ->set('paymentRupees', '500')
            ->set('paymentMethod', 'UPI')
            ->set('paymentReference', 'UTR-9')
            ->call('recordPayment')
            ->assertSet('owedPaise', -50_000);

        $this->assertSame(-50_000, app(StudentFeeBalance::class)->owedPaise($enrollment));
    }

    public function test_recurring_job_posts_one_monthly_charge_per_place(): void
    {
        $school = $this->workingSchool();
        $program = Program::factory()->create(['school_id' => $school->id]);
        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);

        ProgramParticipation::factory()->create([
            'school_id' => $school->id,
            'program_id' => $program->id,
            'student_record_id' => $enrollment->id,
            'status' => ParticipationStatus::Active,
        ]);

        $this->authorized_user(['manage programme fee template']);

        app(SaveProgramFeeTemplate::class)->create($program, [
            'name' => 'Monthly fee',
            'fee_kind' => ProgramFeeKind::RecurringMonthly,
            'amount_paise' => 12_000,
        ], auth()->user());

        $month = Carbon::parse('2026-09-01');

        $first = app(PostRecurringProgrammeFees::class)->forSchool($school, $month, auth()->user());
        $second = app(PostRecurringProgrammeFees::class)->forSchool($school, $month, auth()->user());

        $this->assertCount(1, $first);
        $this->assertCount(0, $second);
        $this->assertSame(12_000, app(StudentFeeBalance::class)->owedPaise($enrollment));
    }
}
