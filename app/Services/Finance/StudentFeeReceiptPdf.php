<?php

namespace App\Services\Finance;

use App\Models\StudentFeeReceipt;
use App\Services\Print\PrintService;
use Illuminate\Http\Response;

class StudentFeeReceiptPdf
{
    public function download(StudentFeeReceipt $receipt): Response
    {
        $receipt->load(['studentRecord.user', 'ledgerEntry']);

        $school = current_school();

        return PrintService::download('print.student-fee-receipt', [
            'receipt' => $receipt,
            'school' => $school,
            'learnerName' => $receipt->studentRecord?->user?->name ?? 'Learner',
        ], 'Receipt-'.$receipt->receipt_number, ['paper' => 'a4', 'orientation' => 'portrait']);
    }
}
