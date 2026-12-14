<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Http\Controllers\Controller;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8LookupAttendanceForDate;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class Autom8ChildAttendanceLookupController extends Controller
{
    public function __invoke(
        Request $request,
        string $childId,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
        Autom8LookupAttendanceForDate $attendance,
        RecordParentLookupAudit $audit,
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

        $date = (string) $request->query('date', now()->toDateString());

        $audit->record($channel, $request, 'children.attendance', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json([
            'child_id' => $childId,
            'date' => $date,
            'status' => $attendance->status($enrollment, $date),
        ]);
    }
}
