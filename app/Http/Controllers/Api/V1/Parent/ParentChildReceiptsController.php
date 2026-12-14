<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\StudentFeeReceipt;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentChildReceiptsController extends Controller
{
    public function __invoke(Request $request, StudentRecord $studentRecord, GuardianChildAccess $access): JsonResponse
    {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $receipts = StudentFeeReceipt::query()
            ->where('student_record_id', $studentRecord->id)
            ->orderByDesc('issued_at')
            ->limit(50)
            ->get(['id', 'receipt_number', 'amount_paise', 'issued_at']);

        return response()->json([
            'enrollment_id' => $studentRecord->id,
            'data' => $receipts->map(fn (StudentFeeReceipt $receipt): array => [
                'id' => $receipt->id,
                'receipt_number' => $receipt->receipt_number,
                'amount_paise' => $receipt->amount_paise,
                'issued_at' => $receipt->issued_at->toIso8601String(),
                'pdf_url' => route('api.v1.parent.receipts.pdf', $receipt),
            ]),
        ]);
    }
}
