<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Actions\ParentApi\RecordParentTourRequest;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParentChildTourController extends Controller
{
    public function store(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        RecordParentTourRequest $recordTour,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $validated = $request->validate([
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'child_name' => ['nullable', 'string', 'max:120'],
            'visit_at' => ['nullable', 'date'],
        ]);

        try {
            $enquiry = $recordTour->record($request->user(), $studentRecord, $validated);
        } catch (InvalidValueException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'enquiry_id' => $enquiry->id,
            'status' => $enquiry->status->value,
        ], Response::HTTP_CREATED);
    }
}
