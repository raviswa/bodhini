<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Actions\ParentApi\RecordParentLeaveRequest;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParentChildLeaveController extends Controller
{
    public function store(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        RecordParentLeaveRequest $recordLeave,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $validated = $request->validate([
            'leave_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $leave = $recordLeave->record(
                $request->user(),
                $studentRecord,
                $validated['leave_date'],
                $validated['note'] ?? null,
            );
        } catch (InvalidValueException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'id' => $leave->id,
            'leave_date' => $leave->leave_date?->toDateString(),
            'status' => $leave->status->value,
        ], Response::HTTP_CREATED);
    }
}
