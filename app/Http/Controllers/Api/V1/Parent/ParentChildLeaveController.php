<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Actions\ParentApi\RecordParentLeaveRequest;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use App\Services\ParentApi\ParentMenuLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParentChildLeaveController extends Controller
{
    public function index(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        ParentMenuLookup $menu,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        return response()->json([
            'enrollment_id' => $studentRecord->id,
            'data' => $menu->leaveRequests($studentRecord),
        ]);
    }

    public function store(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        RecordParentLeaveRequest $recordLeave,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $validated = $request->validate([
            'leave_date' => ['required_without:leave_from', 'nullable', 'date'],
            'leave_from' => ['required_without:leave_date', 'nullable', 'date'],
            'leave_until' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $from = (string) ($validated['leave_from'] ?? $validated['leave_date']);
        $until = isset($validated['leave_until']) ? (string) $validated['leave_until'] : $from;

        try {
            $leave = $recordLeave->record(
                $request->user(),
                $studentRecord,
                $from,
                $validated['note'] ?? null,
                $until,
            );
        } catch (InvalidValueException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'id' => $leave->id,
            'leave_date' => $leave->leave_date->toDateString(),
            'leave_until' => $leave->leave_until->toDateString(),
            'status' => $leave->status->value,
        ], Response::HTTP_CREATED);
    }
}
