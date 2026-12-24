<?php

namespace App\Http\Controllers\Api\Autom8;

use App\Actions\Autom8\MirrorAutom8WhatsappConnection;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\Autom8\Autom8PartnerSignatureVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class Autom8ConnectionChangedController extends Controller
{
    public function __invoke(
        Request $request,
        Autom8PartnerSignatureVerifier $verifier,
        MirrorAutom8WhatsappConnection $mirror,
    ): JsonResponse {
        $rawBody = $request->getContent();

        try {
            $verifier->verify(
                kid: (string) $request->header('X-Autom8-Key-Id'),
                timestamp: (string) $request->header('X-Autom8-Timestamp'),
                nonce: (string) $request->header('X-Autom8-Nonce'),
                signatureHeader: (string) $request->header('X-Autom8-Signature'),
                method: $request->method(),
                pathAndQuery: $request->getPathInfo(),
                rawBody: $rawBody,
            );
        } catch (RuntimeException) {
            return response()->json(['error' => ['code' => 'invalid_signature']], Response::HTTP_UNAUTHORIZED);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode($rawBody, true) ?? [];
        $orgPublicId = (string) ($payload['external_org_id'] ?? '');
        $connection = is_array($payload['connection'] ?? null) ? $payload['connection'] : [];

        $organization = Organization::query()->where('public_id', $orgPublicId)->first();

        if ($organization === null || ($payload['event'] ?? '') !== 'connection.changed') {
            return response()->json(['error' => ['code' => 'invalid_payload']], Response::HTTP_BAD_REQUEST);
        }

        $mirror->mirror($organization, $connection);

        return response()->json(['ok' => true]);
    }
}
