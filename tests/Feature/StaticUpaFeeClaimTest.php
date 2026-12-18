<?php

namespace Tests\Feature;

use App\Actions\Finance\ConfirmStaticUpaPaymentClaim;
use App\Actions\Finance\CreateStaticUpaPaymentClaim;
use App\Actions\Finance\ImportBankStatementCsv;
use App\Actions\Finance\MatchStaticUpaClaimsToStatement;
use App\Actions\Finance\PostStudentFeeLedgerEntry;
use App\Actions\Identity\ChangeGuardianLink;
use App\Console\Commands\NudgeOwnersForBankStatements;
use App\Console\Commands\RemindDueProgrammeFees;
use App\Enums\StaticUpaClaimStatus;
use App\Enums\StudentFeeLedgerEntryType;
use App\Models\Autom8OutboxEvent;
use App\Models\Organization;
use App\Models\SchoolPaymentSetting;
use App\Models\SchoolStatementNudgeState;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Finance\StudentFeeBalance;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StaticUpaFeeClaimTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    /**
     * @return array{0: StudentRecord, 1: User}
     */
    private function enrollmentWithStaticUpa(int $owedPaise = 25_000): array
    {
        $school = $this->workingSchool();

        if ($school->organization_id === null) {
            $school->update(['organization_id' => Organization::factory()->create()->id]);
            $school->refresh();
        }

        TenantWhatsappChannel::factory()
            ->forOrganization($school->organization)
            ->connected()
            ->create([
                'school_id' => $school->id,
                'campus_key' => $school->public_id,
                'autom8_channel_id' => (string) Str::ulid(),
            ]);

        SchoolPaymentSetting::query()->updateOrCreate(
            ['school_id' => $school->id],
            [
                'static_upa_enabled' => true,
                'static_upa_vpa' => 'school@okaxis',
                'static_upa_payee_name' => 'Bodhini School',
            ],
        );

        $this->authorized_user(['record programme fee payment', 'upload bank statements']);
        $staff = auth()->user();
        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $guardian = User::factory()->create(['phone' => '+919876543210']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $staff);

        app(PostStudentFeeLedgerEntry::class)->post(
            enrollment: $enrollment,
            entryType: StudentFeeLedgerEntryType::Charge,
            amountPaise: $owedPaise,
            description: 'Term fee',
            actor: $staff,
        );

        return [$enrollment, $guardian];
    }

    public function test_staff_can_confirm_a_static_upa_claim_without_statement(): void
    {
        [$enrollment, $guardian] = $this->enrollmentWithStaticUpa();

        $claim = app(CreateStaticUpaPaymentClaim::class)->create(
            $enrollment,
            'UTRSTATIC001',
            25_000,
            $guardian,
        );

        app(ConfirmStaticUpaPaymentClaim::class)->confirm($claim, auth()->user());

        $this->assertSame(StaticUpaClaimStatus::StaffConfirmed, $claim->fresh()->status);
        $this->assertSame(0, app(StudentFeeBalance::class)->owedPaise($enrollment->fresh()));
        $this->assertNotNull($claim->fresh()->confirmed_receipt_id);
    }

    public function test_statement_csv_match_posts_ledger_by_utr(): void
    {
        [$enrollment, $guardian] = $this->enrollmentWithStaticUpa(15_000);

        app(CreateStaticUpaPaymentClaim::class)->create(
            $enrollment,
            'UTRCSV12345',
            15_000,
            $guardian,
        );

        Storage::fake('local');
        Storage::disk('local')->put('statements/week.csv', "date,amount,utr,narration\n2026-12-01,150.00,UTRCSV12345,UPI\n");

        $upload = app(ImportBankStatementCsv::class)->import(
            $enrollment->school,
            'statements/week.csv',
            now()->startOfWeek(),
            now()->endOfWeek(),
            auth()->user(),
            'week.csv',
        );

        $matched = app(MatchStaticUpaClaimsToStatement::class)->matchUpload($upload);

        $this->assertSame(1, $matched);
        $this->assertSame(0, app(StudentFeeBalance::class)->owedPaise($enrollment->fresh()));
    }

    public function test_owner_nudge_records_state_while_claims_are_pending(): void
    {
        [$enrollment, $guardian] = $this->enrollmentWithStaticUpa();

        app(CreateStaticUpaPaymentClaim::class)->create(
            $enrollment,
            'UTRPENDING99',
            25_000,
            $guardian,
        );

        $this->artisan(NudgeOwnersForBankStatements::class)->assertSuccessful();

        $this->assertSame(1, SchoolStatementNudgeState::query()->where('school_id', $enrollment->school_id)->count());
        $this->assertSame(1, SchoolStatementNudgeState::query()->first()->nudge_count);
    }

    public function test_due_reminder_skips_cleared_balances(): void
    {
        [$enrollment, $guardian] = $this->enrollmentWithStaticUpa(10_000);

        app(ConfirmStaticUpaPaymentClaim::class)->confirm(
            app(CreateStaticUpaPaymentClaim::class)->create($enrollment, 'UTRCLEARED01', 10_000, $guardian),
            auth()->user(),
        );

        Autom8OutboxEvent::query()->delete();

        $this->artisan(RemindDueProgrammeFees::class, ['--school' => $enrollment->school_id])->assertSuccessful();

        $this->assertSame(0, Autom8OutboxEvent::query()->where('event_type', 'fee_due_reminder')->count());
    }
}
