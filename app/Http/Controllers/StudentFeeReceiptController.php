<?php

namespace App\Http\Controllers;

use App\Models\StudentFeeReceipt;
use App\Services\Finance\StudentFeeReceiptPdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StudentFeeReceiptController extends Controller
{
    public function pdf(Request $request, StudentFeeReceipt $receipt, StudentFeeReceiptPdf $pdf): Response
    {
        Gate::authorize('view', $receipt);

        return $pdf->download($receipt);
    }
}
