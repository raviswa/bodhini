<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\StudentFeeLedgerEntryType;
use App\Exceptions\InvalidValueException;
use App\Models\School;
use App\Models\StudentFeePaymentSchedule;
use App\Models\StudentFeeReceipt;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Finance\AcademyFinancialYear;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Record a manual programme fee payment and issue a campus receipt.
 */
class RecordStudentFeePayment
{
    public function __construct(
        private PostStudentFeeLedgerEntry $postLedger,
        private AcademyFinancialYear $financialYear,
        private RecordAuditEvent $audit,
        private CancelOpenFeePaymentOrders $cancelOpenOrders,
        private QueueFeeReceiptIssued $queueReceiptIssued,
    ) {}

    /**
     * @throws InvalidValueException
     */
    public function record(
        StudentRecord $enrollment,
        int $amountPaise,
        string $paymentMethod,
        ?string $reference = null,
        ?CarbonInterface $receivedOn = null,
        ?User $actor = null,
        ?int $paymentScheduleId = null,
    ): StudentFeeReceipt {
        if ($amountPaise <= 0) {
            throw new InvalidValueException('Payment must be more than zero paise.');
        }

        $actor ??= auth()->user();
        $receivedOn ??= now();

        return DB::transaction(function () use ($enrollment, $amountPaise, $paymentMethod, $reference, $receivedOn, $actor, $paymentScheduleId): StudentFeeReceipt {
            $school = School::query()->lockForUpdate()->findOrFail($enrollment->school_id);
            $organizationId = $school->organization_id;

            if ($organizationId === null) {
                throw new InvalidValueException('This campus must belong to an organization before receipts can be issued.');
            }

            $fyStart = $this->financialYear->startYearFor($receivedOn);
            $sequence = DB::table('student_fee_receipt_sequences')
                ->where('school_id', $school->id)
                ->where('financial_year_start', $fyStart)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                DB::table('student_fee_receipt_sequences')->insert([
                    'school_id' => $school->id,
                    'financial_year_start' => $fyStart,
                    'next_number' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $number = 1;
            } else {
                $number = (int) $sequence->next_number;
                DB::table('student_fee_receipt_sequences')
                    ->where('id', $sequence->id)
                    ->update(['next_number' => $number + 1, 'updated_at' => now()]);
            }

            $receiptNumber = sprintf('RCP/%d-%02d/%04d', $fyStart, ($fyStart + 1) % 100, $number);

            $ledgerEntry = $this->postLedger->post(
                enrollment: $enrollment,
                entryType: StudentFeeLedgerEntryType::Payment,
                amountPaise: $amountPaise,
                description: 'Fee payment received',
                actor: $actor,
                effectiveOn: $receivedOn,
                context: [
                    'payment_method' => $paymentMethod,
                    'payment_reference' => $reference,
                ],
            );

            $receipt = StudentFeeReceipt::query()->create([
                'organization_id' => $organizationId,
                'school_id' => $school->id,
                'operating_entity_id' => $school->operating_entity_id,
                'student_record_id' => $enrollment->id,
                'ledger_entry_id' => $ledgerEntry->id,
                'receipt_number' => $receiptNumber,
                'financial_year_start' => $fyStart,
                'amount_paise' => $amountPaise,
                'payment_method' => $paymentMethod,
                'payment_reference' => $reference,
                'issued_at' => $receivedOn,
                'issued_by' => $actor?->id,
            ]);

            $this->audit->record(AuditAction::StudentFeeReceiptIssued, $receipt, [
                'amount_paise' => $amountPaise,
            ], $actor);

            if ($paymentScheduleId !== null) {
                $schedule = StudentFeePaymentSchedule::query()
                    ->where('student_record_id', $enrollment->id)
                    ->find($paymentScheduleId);

                if ($schedule !== null) {
                    app(MarkPaymentSchedulePaid::class)->mark($schedule, $ledgerEntry);
                }
            }

            if ($paymentMethod !== 'razorpay_upi_qr') {
                $this->cancelOpenOrders->cancelForEnrollment($enrollment);
            }

            DB::afterCommit(function () use ($receipt): void {
                $this->queueReceiptIssued->queue($receipt);
            });

            return $receipt;
        });
    }
}
