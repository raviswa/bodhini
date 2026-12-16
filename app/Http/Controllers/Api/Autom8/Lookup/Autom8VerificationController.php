<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Http\Controllers\Controller;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Autom8VerificationController extends Controller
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

        /** @var array{phone?: string, child_id?: string, method?: string, code?: string} $body */
        $body = $request->json()->all();

        $childId = (string) ($body['child_id'] ?? '');
        $enrollment = $children->resolve($organization, $channel, $childId);

        if ($enrollment === null) {
            return response()->json(['error' => ['code' => 'verification_required']], Response::HTTP_UNAUTHORIZED);
        }

        $phone = (string) ($body['phone'] ?? '');
        $method = (string) ($body['method'] ?? 'pin');
        $code = (string) ($body['code'] ?? '');

        if (!$verification->verifyCode($phone, $enrollment, $code, $method)) {
            return response()->json(['error' => ['code' => 'verification_required']], Response::HTTP_UNAUTHORIZED);
        }

        $tokenPayload = $verification->issueToken($enrollment, $method, $phone);

        $audit->record(
            $channel,
            $request,
            'verification',
            $phone,
            $childId,
            $method,
        );

        return response()->json($tokenPayload);
    }
}
