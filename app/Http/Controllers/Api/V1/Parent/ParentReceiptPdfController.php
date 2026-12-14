<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\StudentFeeReceipt;
use App\Services\Finance\StudentFeeReceiptPdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParentReceiptPdfController extends Controller
{
    public function __invoke(Request $request, StudentFeeReceipt $receipt, StudentFeeReceiptPdf $pdf): Response
    {
        $this->authorize('view', $receipt);

        return $pdf->download($receipt);
    }
}
