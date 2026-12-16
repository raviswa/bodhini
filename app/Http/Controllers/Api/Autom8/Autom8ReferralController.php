<?php

namespace App\Http\Controllers\Api\Autom8;

use App\Actions\Admissions\RecordParentReferral;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8CampusKeyResolver;
use App\Services\Autom8\RecordParentLookupAudit;
use App\Services\ParentApi\GuardianChildAccess;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Record a guardian's "refer a friend" sent through the WhatsApp bot.
 */
class Autom8ReferralController extends Controller
{
    public function __invoke(
        Request $request,
        Autom8CampusKeyResolver $campuses,
        GuardianChildAccess $access,
        ParentApiPhone $phones,
        RecordParentReferral $recordReferral,
        RecordParentLookupAudit $audit,
    ): JsonResponse {
        /** @var TenantWhatsappChannel $channel */
        $channel = $request->attributes->get('autom8_channel');
        $organization = $channel->organization()->firstOrFail();

        $validated = $request->validate([
            'guardian_phone' => ['required', 'string', 'max:30'],
            'campus_key' => ['nullable', 'string', 'max:64'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'child_name' => ['nullable', 'string', 'max:150'],
        ]);

        $campusKey = $channel->isOrgDefault()
            ? (string) ($validated['campus_key'] ?? $channel->campus_key)
            : (string) $channel->campus_key;

        $school = $campuses->schoolForCampusKey($organization, $campusKey);

        if ($school === null) {
            return response()->json(['error' => ['code' => 'campus_not_found']], Response::HTTP_NOT_FOUND);
        }

        $guardian = User::query()
            ->whereIn('phone', $phones->variants($validated['guardian_phone']))
            ->get()
            ->first(fn (User $user): bool => $access->enrollments($user)->contains('school_id', $school->id));

        if ($guardian === null) {
            return response()->json(['error' => ['code' => 'guardian_not_found']], Response::HTTP_NOT_FOUND);
        }

        try {
            $enquiry = $recordReferral->record($guardian, $school, [
                'contact_name' => $validated['contact_name'],
                'contact_phone' => $validated['contact_phone'],
                'child_name' => $validated['child_name'] ?? null,
            ]);
        } catch (InvalidValueException $exception) {
            return response()->json([
                'error' => ['code' => 'invalid_fields', 'message' => $exception->getMessage()],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $audit->record($channel, $request, 'referrals', $phones->normalize($validated['guardian_phone']));

        return response()->json([
            'enquiry_id' => $enquiry->id,
            'already_open' => !$enquiry->wasRecentlyCreated,
        ], $enquiry->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK);
    }
}
