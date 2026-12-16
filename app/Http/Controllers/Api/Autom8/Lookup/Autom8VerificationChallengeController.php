<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Http\Controllers\Controller;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class Autom8VerificationChallengeController extends Controller
{
    public function __invoke(
        Request $request,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
        RecordParentLookupAudit $audit,
    ): JsonResponse {
        /** @var TenantWhatsappChannel $channel */
        $channel = $request->attributes->get('autom8_channel');
        $organization = $channel->organization()->firstOrFail();

        /** @var array{phone?: string, child_id?: string} $body */
        $body = $request->json()->all();

        $childId = (string) ($body['child_id'] ?? '');
        $phone = (string) ($body['phone'] ?? '');
        $enrollment = $children->resolve($organization, $channel, $childId);

        if ($enrollment === null || $phone === '') {
            return response()->json(['error' => ['code' => 'verification_required']], Response::HTTP_UNAUTHORIZED);
        }

        try {
            $challenge = $verification->issueOtp($phone, $enrollment);
        } catch (InvalidArgumentException) {
            return response()->json(['error' => ['code' => 'verification_required']], Response::HTTP_UNAUTHORIZED);
        }

        $audit->record(
            $channel,
            $request,
            'verification_challenge',
            $phone,
            $childId,
            'otp',
        );

        return response()->json($challenge);
    }
}
