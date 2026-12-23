<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Actions\ParentApi\RecordParentLeaveRequest;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use App\Services\ParentApi\ParentMenuLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class Autom8ChildLeaveLookupController extends Controller
{
    public function index(
        Request $request,
        string $childId,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
        ParentMenuLookup $menu,
        RecordParentLookupAudit $audit,
    ): JsonResponse {
        $enrollment = $this->verifiedEnrollment($request, $childId, $children, $verification);

        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        /** @var TenantWhatsappChannel $channel */
        $channel = $request->attributes->get('autom8_channel');
        $audit->record($channel, $request, 'children.leave', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json([
            'child_id' => $childId,
            'leave_requests' => $menu->leaveRequests($enrollment),
        ]);
    }

    public function store(
        Request $request,
        string $childId,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
        RecordParentLeaveRequest $recordLeave,
        RecordParentLookupAudit $audit,
    ): JsonResponse {
        $enrollment = $this->verifiedEnrollment($request, $childId, $children, $verification);

        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        $validated = $request->validate([
            'leave_date' => ['required_without:leave_from', 'nullable', 'date'],
            'leave_from' => ['required_without:leave_date', 'nullable', 'date'],
            'leave_until' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string'],
        ]);

        $guardian = $this->guardian($request, $verification);

        if ($guardian === null) {
            return response()->json(['error' => ['code' => 'guardian_not_found']], Response::HTTP_NOT_FOUND);
        }

        $from = (string) ($validated['leave_from'] ?? $validated['leave_date']);
        $until = isset($validated['leave_until']) ? (string) $validated['leave_until'] : $from;

        try {
            $leave = $recordLeave->record($guardian, $enrollment, $from, $validated['note'] ?? null, $until);
        } catch (InvalidValueException $exception) {
            return response()->json(['error' => ['code' => 'invalid_leave', 'message' => $exception->getMessage()]], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        /** @var TenantWhatsappChannel $channel */
        $channel = $request->attributes->get('autom8_channel');
        $audit->record($channel, $request, 'children.leave.store', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json([
            'child_id' => $childId,
            'leave_request' => [
                'id' => $leave->id,
                'leave_date' => $leave->leave_date->toDateString(),
                'leave_until' => $leave->leave_until->toDateString(),
                'note' => $leave->note,
                'status' => $leave->status->value,
                'decision' => 'pending',
            ],
        ], Response::HTTP_CREATED);
    }

    private function verifiedEnrollment(
        Request $request,
        string $childId,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
    ): StudentRecord|JsonResponse {
        /** @var TenantWhatsappChannel $channel */
        $channel = $request->attributes->get('autom8_channel');
        $organization = $channel->organization()->firstOrFail();

        $enrollment = $children->resolve($organization, $channel, $childId);

        if ($enrollment === null) {
            return response()->json(['error' => ['code' => 'guardian_not_found']], Response::HTTP_NOT_FOUND);
        }

        try {
            $verification->assertVerified((string) $request->header('X-Autom8-Verification'), $enrollment);
        } catch (InvalidArgumentException) {
            return response()->json(['error' => ['code' => 'verification_required']], Response::HTTP_UNAUTHORIZED);
        }

        return $enrollment;
    }

    private function guardian(Request $request, Autom8LookupVerification $verification): ?User
    {
        $guardianPhone = $verification->guardianPhoneForToken((string) $request->header('X-Autom8-Verification'))
            ?? (string) $request->input('phone', $request->query('phone', ''));

        if ($guardianPhone === '') {
            return null;
        }

        return User::query()->where('phone', $guardianPhone)->first();
    }
}
