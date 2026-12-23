<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Actions\Portal\SubmitPortalRequest;
use App\Enums\PortalArea;
use App\Enums\PortalRequestType;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use App\Services\ParentApi\ParentMenuLookup;
use App\Services\Portal\PortalAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ParentChildFamilyRequestsController extends Controller
{
    public function index(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        ParentMenuLookup $menu,
        PortalAccess $portal,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);
        abort_unless($portal->areaIsOpen(PortalArea::Requests, $studentRecord->school_id), 404);

        return response()->json([
            'enrollment_id' => $studentRecord->id,
            'data' => $menu->familyRequests($studentRecord),
        ]);
    }

    public function store(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        SubmitPortalRequest $submit,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'type' => ['nullable', Rule::enum(PortalRequestType::class)],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $portalRequest = $submit->submit(
                enrollment: $studentRecord,
                subject: trim((string) $validated['subject']),
                type: PortalRequestType::from($validated['type'] ?? PortalRequestType::Document->value),
                message: isset($validated['message']) && trim((string) $validated['message']) !== '' ? trim((string) $validated['message']) : null,
                person: $request->user(),
            );
        } catch (InvalidValueException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'id' => $portalRequest->id,
            'type' => $portalRequest->type->value,
            'subject' => (string) $portalRequest->subject,
            'message' => $portalRequest->message,
            'status' => $portalRequest->status->value,
            'response' => null,
            'answered_at' => null,
            'asked_at' => $portalRequest->created_at?->toIso8601String(),
        ], Response::HTTP_CREATED);
    }
}
