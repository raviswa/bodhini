<?php

namespace App\Services\Finance;

use App\Models\StudentFeeLedgerEntry;
use App\Models\StudentRecord;

/**
 * Outstanding programme fee balance from the append-only ledger.
 */
class StudentFeeBalance
{
    public function owedPaise(StudentRecord $enrollment, ?int $programId = null): int
    {
        $query = StudentFeeLedgerEntry::query()
            ->where('school_id', $enrollment->school_id)
            ->where('student_record_id', $enrollment->id);

        if ($programId !== null) {
            $query->where('program_id', $programId);
        }

        return (int) $query->get()->sum(fn (StudentFeeLedgerEntry $entry): int => $entry->signedAmountPaise());
    }
}
