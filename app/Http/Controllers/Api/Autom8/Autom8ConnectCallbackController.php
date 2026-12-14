<?php

namespace App\Http\Controllers\Api\Autom8;

use App\Actions\Autom8\RecordAutom8ConnectCallback;
use App\Http\Controllers\Controller;
use App\Services\Autom8\Autom8PartnerSignatureVerifier;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autom8 completion callback (contract §4.1 step 5).
 */
class Autom8ConnectCallbackController extends Controller
{
    public function __invoke(
        Request $request,
        Autom8PartnerSignatureVerifier $verifier,
        RecordAutom8ConnectCallback $recordCallback,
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

        /** @var array{state?: string, workspace_id?: string, channel_id?: string} $payload */
        $payload = json_decode($rawBody, true) ?? [];

        if (!isset($payload['state'], $payload['workspace_id'], $payload['channel_id'])) {
            return response()->json(['error' => ['code' => 'invalid_payload']], Response::HTTP_BAD_REQUEST);
        }

        try {
            $recordCallback->record([
                'state' => $payload['state'],
                'workspace_id' => $payload['workspace_id'],
                'channel_id' => $payload['channel_id'],
            ]);
        } catch (ModelNotFoundException) {
            return response()->json(['error' => ['code' => 'session_not_found']], Response::HTTP_NOT_FOUND);
        }

        return response()->json(['ok' => true]);
    }
}
