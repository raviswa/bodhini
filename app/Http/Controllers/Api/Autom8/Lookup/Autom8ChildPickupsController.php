<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Actions\Identity\SaveAuthorisedPickup;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\AuthorisedPickup;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use App\Services\ParentApi\GuardianChildAccess;
use App\Services\ParentApi\ParentApiPhone;
use App\Services\ParentApi\ParentPickupAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read and add authorised pickup people for a child, after the guardian passes step-up.
 */
class Autom8ChildPickupsController extends Controller
{
    public function __construct(
        private Autom8LookupChildResolver $children,
        private Autom8LookupVerification $verification,
        private RecordParentLookupAudit $audit,
        private ParentPickupAccess $pickupAccess,
    ) {}

    public function index(Request $request, string $childId): JsonResponse
    {
        $channel = $this->channel($request);
        $enrollment = $this->verifiedEnrollment($request, $channel, $childId);

        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        $pickups = AuthorisedPickup::query()
            ->where('student_record_id', $enrollment->id)
            ->where('school_id', $enrollment->school_id)
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (AuthorisedPickup $pickup): array => [
                'id' => $pickup->id,
                'name' => $pickup->name,
                'phone' => $pickup->phone,
                'relationship' => $pickup->relationship,
            ])
            ->values();

        $this->audit->record($channel, $request, 'children.pickups', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json(['child_id' => $childId, 'pickups' => $pickups]);
    }

    public function store(
        Request $request,
        string $childId,
        SaveAuthorisedPickup $save,
        GuardianChildAccess $access,
        ParentApiPhone $phones,
    ): JsonResponse {
        $channel = $this->channel($request);
        $enrollment = $this->verifiedEnrollment($request, $channel, $childId);

        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        $validated = $request->validate([
            'guardian_phone' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'relationship' => ['nullable', 'string', 'max:100'],
        ]);

        $guardian = User::query()
            ->whereIn('phone', $phones->variants($validated['guardian_phone']))
            ->get()
            ->first(fn (User $user): bool => $access->guardianCanViewEnrollment($user, $enrollment));

        if ($guardian === null) {
            return response()->json(['error' => ['code' => 'guardian_not_found']], Response::HTTP_NOT_FOUND);
        }

        unset($validated['guardian_phone']);

        school_context()->set($enrollment->school, remember: false);

        try {
            $pickup = $save->create($enrollment, $validated, $guardian);
        } catch (InvalidValueException $exception) {
            return response()->json([
                'error' => ['code' => 'invalid_fields', 'message' => $exception->getMessage()],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->audit->record($channel, $request, 'children.pickups_add', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json([
            'child_id' => $childId,
            'pickup' => [
                'id' => $pickup->id,
                'name' => $pickup->name,
                'phone' => $pickup->phone,
                'relationship' => $pickup->relationship,
            ],
        ], Response::HTTP_CREATED);
    }

    private function channel(Request $request): TenantWhatsappChannel
    {
        /** @var TenantWhatsappChannel */
        return $request->attributes->get('autom8_channel');
    }

    /**
     * Resolve the child, check step-up and the campus pickup setting, or give the refusal to send.
     */
    private function verifiedEnrollment(Request $request, TenantWhatsappChannel $channel, string $childId): StudentRecord|JsonResponse
    {
        $organization = $channel->organization()->firstOrFail();
        $enrollment = $this->children->resolve($organization, $channel, $childId);

        if ($enrollment === null) {
            return response()->json(['error' => ['code' => 'guardian_not_found']], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->verification->assertVerified((string) $request->header('X-Autom8-Verification'), $enrollment);
        } catch (InvalidArgumentException) {
            return response()->json(['error' => ['code' => 'verification_required']], Response::HTTP_UNAUTHORIZED);
        }

        if (!$this->pickupAccess->campusHasPickupVerification($enrollment)) {
            return response()->json(['error' => ['code' => 'pickups_not_enabled']], Response::HTTP_NOT_FOUND);
        }

        return $enrollment;
    }
}
