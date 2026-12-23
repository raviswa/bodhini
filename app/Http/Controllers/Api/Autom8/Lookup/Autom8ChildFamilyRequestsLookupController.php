<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Actions\Portal\SubmitPortalRequest;
use App\Enums\PortalArea;
use App\Enums\PortalRequestType;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use App\Services\ParentApi\ParentMenuLookup;
use App\Services\Portal\PortalAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class Autom8ChildFamilyRequestsLookupController extends Controller
{
    public function index(
        Request $request,
        string $childId,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
        ParentMenuLookup $menu,
        PortalAccess $portal,
        RecordParentLookupAudit $audit,
    ): JsonResponse {
        $enrollment = $this->verifiedEnrollment($request, $childId, $children, $verification);

        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        if (!$portal->areaIsOpen(PortalArea::Requests, $enrollment->school_id)) {
            return response()->json(['error' => ['code' => 'requests_closed']], Response::HTTP_NOT_FOUND);
        }

        /** @var TenantWhatsappChannel $channel */
        $channel = $request->attributes->get('autom8_channel');
        $audit->record($channel, $request, 'children.family-requests', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json([
            'child_id' => $childId,
            'family_requests' => $menu->familyRequests($enrollment),
        ]);
    }

    public function store(
        Request $request,
        string $childId,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
        SubmitPortalRequest $submit,
        RecordParentLookupAudit $audit,
    ): JsonResponse {
        $enrollment = $this->verifiedEnrollment($request, $childId, $children, $verification);

        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'type' => ['nullable', Rule::enum(PortalRequestType::class)],
            'message' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string'],
        ]);

        $guardianPhone = $verification->guardianPhoneForToken((string) $request->header('X-Autom8-Verification'))
            ?? (string) ($validated['phone'] ?? $request->query('phone', ''));
        $guardian = $guardianPhone !== '' ? User::query()->where('phone', $guardianPhone)->first() : null;

        if ($guardian === null) {
            return response()->json(['error' => ['code' => 'guardian_not_found']], Response::HTTP_NOT_FOUND);
        }

        try {
            $portalRequest = $submit->submit(
                enrollment: $enrollment,
                subject: trim((string) $validated['subject']),
                type: PortalRequestType::from($validated['type'] ?? PortalRequestType::Document->value),
                message: isset($validated['message']) && trim((string) $validated['message']) !== '' ? trim((string) $validated['message']) : null,
                person: $guardian,
            );
        } catch (InvalidValueException $exception) {
            return response()->json(['error' => ['code' => 'invalid_request', 'message' => $exception->getMessage()]], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        /** @var TenantWhatsappChannel $channel */
        $channel = $request->attributes->get('autom8_channel');
        $audit->record($channel, $request, 'children.family-requests.store', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json([
            'child_id' => $childId,
            'family_request' => [
                'id' => $portalRequest->id,
                'type' => $portalRequest->type->value,
                'subject' => (string) $portalRequest->subject,
                'message' => $portalRequest->message,
                'status' => $portalRequest->status->value,
                'response' => null,
                'answered_at' => null,
                'asked_at' => $portalRequest->created_at?->toIso8601String(),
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
}
