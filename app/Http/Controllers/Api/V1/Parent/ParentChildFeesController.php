<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Services\Finance\StudentFeeBalance;
use App\Services\ParentApi\GuardianChildAccess;
use App\Services\ParentApi\ParentMenuLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentChildFeesController extends Controller
{
    public function __invoke(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        StudentFeeBalance $balances,
        ParentMenuLookup $menu,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $owedPaise = $balances->owedPaise($studentRecord);

        return response()->json([
            'enrollment_id' => $studentRecord->id,
            'balance_paise' => $owedPaise,
            'balance_inr' => round($owedPaise / 100, 2),
            'extended_hours_charges' => $menu->extendedHoursCharges($studentRecord),
        ]);
    }
}
