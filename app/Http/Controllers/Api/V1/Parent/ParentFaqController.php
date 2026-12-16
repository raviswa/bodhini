<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\CampusKnowledgeBase;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentFaqController extends Controller
{
    public function __invoke(Request $request, GuardianChildAccess $access): JsonResponse
    {
        $enrollmentId = $request->integer('enrollment_id');
        $entries = [];

        if ($enrollmentId > 0) {
            $enrollment = StudentRecord::query()->find($enrollmentId);

            if ($enrollment !== null && $access->guardianCanViewEnrollment($request->user(), $enrollment)) {
                $kb = CampusKnowledgeBase::query()
                    ->where('school_id', $enrollment->school_id)
                    ->first();
                $entries = $kb?->faq_entries ?? [];
            }
        }

        return response()->json([
            'data' => $entries,
            'message' => $entries === []
                ? 'No campus FAQ has been published yet.'
                : null,
        ]);
    }
}
