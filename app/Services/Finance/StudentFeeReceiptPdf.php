<?php

namespace App\Services\Finance;

use App\Models\School;
use App\Models\StudentFeeReceipt;
use App\Services\Print\PrintService;
use Illuminate\Http\Response;

class StudentFeeReceiptPdf
{
    public function download(StudentFeeReceipt $receipt): Response
    {
        return $this->downloadForSchool($receipt, current_school());
    }

    public function downloadForSchool(StudentFeeReceipt $receipt, ?School $school = null): Response
    {
        $receipt->load(['studentRecord.user', 'ledgerEntry']);

        $school ??= School::query()->find($receipt->school_id) ?? current_school();

        return PrintService::download('print.student-fee-receipt', [
            'receipt' => $receipt,
            'school' => $school,
            'learnerName' => $receipt->studentRecord?->user?->name ?? 'Learner',
        ], 'Receipt-'.$receipt->receipt_number, ['paper' => 'a4', 'orientation' => 'portrait']);
    }
}
