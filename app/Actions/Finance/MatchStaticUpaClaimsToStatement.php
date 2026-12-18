<?php

namespace App\Actions\Finance;

use App\Enums\StaticUpaClaimStatus;
use App\Models\BankStatementLine;
use App\Models\BankStatementUpload;
use App\Models\School;
use App\Models\StaticUpaPaymentClaim;
use Illuminate\Support\Facades\DB;

/**
 * Match pending static UPA claims to bank statement lines by UTR (+ amount when present).
 */
class MatchStaticUpaClaimsToStatement
{
    public function __construct(
        private RecordStudentFeePayment $recordPayment,
        private CancelOpenFeePaymentOrders $cancelOpenOrders,
    ) {}

    public function matchUpload(BankStatementUpload $upload): int
    {
        $matched = 0;

        BankStatementLine::query()
            ->where('bank_statement_upload_id', $upload->id)
            ->whereNull('matched_claim_id')
            ->whereNotNull('utr')
            ->orderBy('id')
            ->each(function (BankStatementLine $line) use (&$matched): void {
                if ($this->matchLine($line)) {
                    $matched++;
                }
            });

        $upload->forceFill([
            'matched_count' => ($upload->matched_count ?? 0) + $matched,
            'matched_at' => now(),
            'status' => 'matched',
        ])->save();

        return $matched;
    }

    public function matchPendingForSchool(School $school): int
    {
        $matched = 0;

        StaticUpaPaymentClaim::query()
            ->where('school_id', $school->id)
            ->where('status', StaticUpaClaimStatus::Pending)
            ->orderBy('id')
            ->each(function (StaticUpaPaymentClaim $claim) use (&$matched): void {
                $line = BankStatementLine::query()
                    ->where('school_id', $claim->school_id)
                    ->whereNull('matched_claim_id')
                    ->where('utr', $claim->utr)
                    ->orderBy('id')
                    ->first();

                if ($line === null) {
                    return;
                }

                if ($this->attach($claim, $line)) {
                    $matched++;
                }
            });

        return $matched;
    }

    private function matchLine(BankStatementLine $line): bool
    {
        $claim = StaticUpaPaymentClaim::query()
            ->where('school_id', $line->school_id)
            ->where('status', StaticUpaClaimStatus::Pending)
            ->where('utr', $line->utr)
            ->orderBy('id')
            ->first();

        if ($claim === null) {
            return false;
        }

        return $this->attach($claim, $line);
    }

    private function attach(StaticUpaPaymentClaim $claim, BankStatementLine $line): bool
    {
        return DB::transaction(function () use ($claim, $line): bool {
            $claim = StaticUpaPaymentClaim::query()->lockForUpdate()->findOrFail($claim->id);
            $line = BankStatementLine::query()->lockForUpdate()->findOrFail($line->id);

            if ($claim->status !== StaticUpaClaimStatus::Pending || $line->matched_claim_id !== null) {
                return false;
            }

            if ($line->amount_paise > 0 && abs($line->amount_paise - $claim->amount_paise) > 1) {
                return false;
            }

            $school = School::query()->findOrFail($claim->school_id);
            school_context()->set($school, remember: false);

            $enrollment = $claim->studentRecord()->firstOrFail();

            $receipt = $this->recordPayment->record(
                enrollment: $enrollment,
                amountPaise: $claim->amount_paise,
                paymentMethod: 'static_upa',
                reference: $claim->utr,
            );

            $this->cancelOpenOrders->cancelForEnrollment($enrollment);

            $claim->forceFill([
                'status' => StaticUpaClaimStatus::Matched,
                'matched_statement_line_id' => $line->id,
                'confirmed_receipt_id' => $receipt->id,
                'reviewed_at' => now(),
            ])->save();

            $line->forceFill(['matched_claim_id' => $claim->id])->save();

            return true;
        });
    }
}
