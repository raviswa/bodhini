<?php

namespace App\Http\Middleware;

use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8PartnerSignatureVerifier;
use Closure;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAutom8PartnerLookup
{
    public function __construct(private Autom8PartnerSignatureVerifier $verifier) {}

    public function handle(Request $request, Closure $next): Response
    {
        $rawBody = $request->getContent();

        try {
            $this->verifier->verify(
                kid: (string) $request->header('X-Autom8-Key-Id'),
                timestamp: (string) $request->header('X-Autom8-Timestamp'),
                nonce: (string) $request->header('X-Autom8-Nonce'),
                signatureHeader: (string) $request->header('X-Autom8-Signature'),
                method: $request->method(),
                pathAndQuery: $request->getPathInfo().($request->getQueryString() ? '?'.$request->getQueryString() : ''),
                rawBody: $rawBody,
            );
        } catch (RuntimeException) {
            return response()->json(['error' => ['code' => 'invalid_signature']], Response::HTTP_UNAUTHORIZED);
        }

        $autom8ChannelId = (string) $request->header('X-Autom8-Channel-Id');

        $channel = TenantWhatsappChannel::query()
            ->where('autom8_channel_id', $autom8ChannelId)
            ->first();

        if ($channel === null || !$channel->hasCredentials()) {
            return response()->json(['error' => ['code' => 'channel_not_found']], Response::HTTP_NOT_FOUND);
        }

        $request->attributes->set('autom8_channel', $channel);
        $request->attributes->set('autom8_correlation_id', (string) $request->header('X-Correlation-Id'));

        return $next($request);
    }
}
