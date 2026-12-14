<?php

namespace App\Actions\Finance;

use App\Enums\StudentFeePaymentScheduleStatus;
use App\Models\StudentFeeLedgerEntry;
use App\Models\StudentFeePaymentSchedule;

class MarkPaymentSchedulePaid
{
    public function mark(StudentFeePaymentSchedule $schedule, StudentFeeLedgerEntry $paymentEntry): void
    {
        $schedule->update([
            'status' => StudentFeePaymentScheduleStatus::Paid,
            'paid_ledger_entry_id' => $paymentEntry->id,
        ]);
    }
}
