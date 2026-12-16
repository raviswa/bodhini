<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Actions\ParentApi\PatchChildContactDetails;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class Autom8ChildDetailsPatchController extends Controller
{
    public function __invoke(
        Request $request,
        string $childId,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
        RecordParentLookupAudit $audit,
        PatchChildContactDetails $patchDetails,
        ParentApiPhone $phones,
    ): JsonResponse {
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

        $phone = $phones->normalize((string) $request->input('guardian_phone', ''));
        $guardian = User::query()->where('phone', $phone)->first();

        if ($guardian === null) {
            return response()->json(['error' => ['code' => 'guardian_not_found']], Response::HTTP_NOT_FOUND);
        }

        $validated = $request->validate([
            'guardian_phone' => ['required', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'address_line_2' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'state' => ['sometimes', 'nullable', 'string', 'max:100'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:30'],
            'country' => ['sometimes', 'nullable', 'string', 'max:100'],
            'alternate_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'emergency_contact_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'emergency_contact_relationship' => ['sometimes', 'nullable', 'string', 'max:50'],
            'name' => ['prohibited'],
            'birthday' => ['prohibited'],
            'gender' => ['prohibited'],
            'phone' => ['prohibited'],
            'email' => ['prohibited'],
        ]);

        unset($validated['guardian_phone']);

        try {
            $patchDetails->patch($guardian, $enrollment, $validated);
        } catch (InvalidValueException $exception) {
            return response()->json([
                'error' => ['code' => 'invalid_fields', 'message' => $exception->getMessage()],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $audit->record($channel, $request, 'children.details_patch', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json([
            'child_id' => $childId,
            'updated' => array_keys($validated),
        ]);
    }
}
