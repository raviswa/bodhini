<?php

namespace App\Services\Finance;

use App\Models\School;
use App\Models\StudentFeeReceipt;
use App\Services\Print\PrintService;
use Illuminate\Http\Response;

class StudentFeeReceiptPdf
{
    public function __construct(private FeeReceiptPrintPresenter $presenter) {}

    public function download(StudentFeeReceipt $receipt): Response
    {
        return $this->downloadForSchool($receipt, current_school());
    }

    public function downloadForSchool(StudentFeeReceipt $receipt, ?School $school = null): Response
    {
        $school ??= School::query()->find($receipt->school_id) ?? current_school();

        return PrintService::download(
            'print.student-fee-receipt',
            $this->presenter->forReceipt($receipt, $school),
            'Receipt-'.$receipt->receipt_number,
            ['paper' => 'a4', 'orientation' => 'portrait'],
        );
    }
}
