<?php

namespace App\Http\Controllers\Api\Autom8;

use App\Actions\Autom8\AcceptAutom8ChannelWebhook;
use App\Http\Controllers\Controller;
use App\Services\Autom8\Autom8WebhookSignatureVerifier;
use App\Services\Autom8\TenantWhatsappChannelResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class Autom8ChannelWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        string $webhookChannelUuid,
        TenantWhatsappChannelResolver $resolver,
        Autom8WebhookSignatureVerifier $verifier,
        AcceptAutom8ChannelWebhook $accept,
    ): Response {
        $channel = $resolver->findByWebhookUuid($webhookChannelUuid);

        if ($channel === null || !$channel->hasCredentials()) {
            return response('', SymfonyResponse::HTTP_NOT_FOUND);
        }

        $rawBody = $request->getContent();

        try {
            $verifier->verify(
                $channel,
                (string) $request->header('X-Autom8-Timestamp'),
                (string) $request->header('X-Autom8-Signature'),
                $rawBody,
            );
        } catch (RuntimeException) {
            return response('', SymfonyResponse::HTTP_UNAUTHORIZED);
        }

        /** @var array<string, mixed> $envelope */
        $envelope = json_decode($rawBody, true) ?? [];

        if (!isset($envelope['event_id'], $envelope['event'])) {
            return response('', SymfonyResponse::HTTP_BAD_REQUEST);
        }

        $headerEventId = (string) $request->header('X-Autom8-Event-Id');

        if ($headerEventId !== '' && $headerEventId !== (string) $envelope['event_id']) {
            return response('', SymfonyResponse::HTTP_BAD_REQUEST);
        }

        $accept->accept($channel, $envelope);

        return response('', SymfonyResponse::HTTP_NO_CONTENT);
    }
}
