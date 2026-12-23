<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use App\Services\ParentApi\ParentMenuLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentChildInjuryNotesController extends Controller
{
    public function __invoke(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        ParentMenuLookup $menu,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        return response()->json([
            'enrollment_id' => $studentRecord->id,
            'data' => $menu->injuryNotes($studentRecord),
        ]);
    }
}
