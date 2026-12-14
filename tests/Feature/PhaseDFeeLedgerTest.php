<?php

namespace Tests\Feature;

use App\Actions\Finance\ChargeProgramFee;
use App\Actions\Finance\PostStudentFeeLedgerEntry;
use App\Actions\Finance\RecordStudentFeePayment;
use App\Actions\Finance\SaveProgramFeeTemplate;
use App\Contracts\RazorpayPaymentGateway;
use App\Enums\ParticipationStatus;
use App\Enums\ProgramFeeKind;
use App\Enums\StudentFeeLedgerEntryType;
use App\Livewire\ProgramFeeTemplates;
use App\Models\Program;
use App\Models\ProgramFeeTemplate;
use App\Models\ProgramParticipation;
use App\Models\StudentFeeLedgerEntry;
use App\Models\StudentRecord;
use App\Services\Finance\HourlyExtendedFeeCalculator;
use App\Services\Finance\StudentFeeBalance;
use App\Traits\FeatureTestTrait;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class PhaseDFeeLedgerTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_ledger_lines_are_append_only(): void
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $this->authorized_user(['manage programme fee template', 'read programme fee ledger']);

        $entry = app(PostStudentFeeLedgerEntry::class)->post(
            enrollment: $enrollment,
            entryType: StudentFeeLedgerEntryType::Charge,
            amountPaise: 50_000,
            description: 'Admission fee',
            actor: auth()->user(),
        );

        $this->expectException(RuntimeException::class);
        $entry->update(['description' => 'Changed']);
    }

    public function test_balance_reflects_charges_and_payments(): void
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $this->authorized_user(['manage programme fee template', 'record programme fee payment']);

        $post = app(PostStudentFeeLedgerEntry::class);
        $actor = auth()->user();

        $post->post($enrollment, StudentFeeLedgerEntryType::Charge, 100_000, 'Term fee', $actor);
        $post->post($enrollment, StudentFeeLedgerEntryType::Discount, 10_000, 'Sibling discount', $actor);
        app(RecordStudentFeePayment::class)->record($enrollment, 40_000, 'UPI', 'UTR123', Carbon::parse('2026-05-10'), $actor);

        $owed = app(StudentFeeBalance::class)->owedPaise($enrollment);

        $this->assertSame(50_000, $owed);
    }

    public function test_receipt_numbers_increment_within_financial_year(): void
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $this->authorized_user(['record programme fee payment']);

        $record = app(RecordStudentFeePayment::class);
        $day = Carbon::parse('2026-08-15');
        $first = $record->record($enrollment, 10_000, 'Cash', null, $day, auth()->user());
        $second = $record->record($enrollment, 5_000, 'Cash', null, $day, auth()->user());

        $this->assertStringStartsWith('RCP/2026-27/', $first->receipt_number);
        $this->assertSame('RCP/2026-27/0001', $first->receipt_number);
        $this->assertSame('RCP/2026-27/0002', $second->receipt_number);
    }

    public function test_hourly_extended_calculator_uses_grace_and_included_minutes(): void
    {
        $template = new ProgramFeeTemplate([
            'included_minutes_per_day' => 480,
            'grace_minutes' => 15,
            'hourly_rate_paise' => 6_000,
            'fee_kind' => ProgramFeeKind::HourlyExtended,
        ]);

        $calc = app(HourlyExtendedFeeCalculator::class);

        $none = $calc->amountPaise($template, ['total_minutes' => 490, 'incomplete' => false]);
        $this->assertSame(0, $none);

        $billable = $calc->amountPaise($template, ['total_minutes' => 540, 'incomplete' => false]);
        $this->assertSame(4_500, $billable);
    }

    public function test_programme_page_lists_fee_templates(): void
    {
        $program = Program::factory()->create(['school_id' => $this->workingSchool()->id]);

        $this->authorized_user(['read program', 'read programme fee ledger', 'manage programme fee template']);

        app(SaveProgramFeeTemplate::class)->create($program, [
            'name' => 'Monthly tuition',
            'fee_kind' => ProgramFeeKind::RecurringMonthly,
            'amount_paise' => 75_000,
        ], auth()->user());

        Livewire::test(ProgramFeeTemplates::class, ['program' => $program])
            ->assertSee('Monthly tuition')
            ->assertSee('₹750.00');
    }

    public function test_fixed_template_charge_posts_ledger_line(): void
    {
        $program = Program::factory()->create(['school_id' => $this->workingSchool()->id]);
        $enrollment = StudentRecord::factory()->create(['school_id' => $program->school_id]);
        $participation = ProgramParticipation::factory()->create([
            'school_id' => $program->school_id,
            'program_id' => $program->id,
            'student_record_id' => $enrollment->id,
            'status' => ParticipationStatus::Active,
        ]);

        $this->authorized_user(['manage programme fee template', 'read programme fee ledger']);

        $template = app(SaveProgramFeeTemplate::class)->create($program, [
            'name' => 'Joining fee',
            'fee_kind' => ProgramFeeKind::OneTime,
            'amount_paise' => 25_000,
        ], auth()->user());

        $entry = app(ChargeProgramFee::class)->charge($participation, $template, null, auth()->user());

        $this->assertInstanceOf(StudentFeeLedgerEntry::class, $entry);
        $this->assertSame(25_000, app(StudentFeeBalance::class)->owedPaise($enrollment, $program->id));
    }

    public function test_razorpay_gateway_stub_returns_order_handle(): void
    {
        $order = app(RazorpayPaymentGateway::class)->createOrder([
            'amount_paise' => 100,
            'receipt' => 'RCP/test',
            'notes' => ['student' => '1'],
        ]);

        $this->assertSame('razorpay', $order['provider']);
        $this->assertSame('created', $order['status']);
        $this->assertStringStartsWith('order_stub_', $order['order_id']);
    }
}
