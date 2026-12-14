<?php

namespace App\Actions\Autom8;

use App\Enums\Autom8OutboxStatus;
use App\Exceptions\Autom8SendBlockedException;
use App\Jobs\DeliverAutom8OutboxEvent;
use App\Models\Autom8OutboxEvent;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8EventSlugRegistry;
use App\Services\Autom8\Autom8MarketingConsentChecker;
use App\Services\Autom8\Autom8TemplateSendResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class EnqueueAutom8PartnerEvent
{
    public function __construct(
        private Autom8EventSlugRegistry $slugRegistry,
        private Autom8TemplateSendResolver $templateResolver,
        private Autom8MarketingConsentChecker $marketingConsent,
    ) {}

    /**
     * @param  array<string, string>  $variables
     */
    public function enqueue(
        TenantWhatsappChannel $channel,
        string $slug,
        string $language,
        string $recipientE164,
        string $campusKey,
        array $variables,
        ?string $idempotencyKey = null,
        string $categoryIntent = 'utility',
        ?string $broadcastId = null,
        ?string $consentRef = null,
    ): Autom8OutboxEvent {
        if (!$channel->workflowEnabled($slug)) {
            throw new Autom8SendBlockedException('Workflow disabled for slug: '.$slug);
        }

        if (!$channel->canSendMessages()) {
            throw new Autom8SendBlockedException('WhatsApp channel cannot send messages.');
        }

        if (!in_array($language, ['en', 'ta', 'hi'], true)) {
            throw new InvalidArgumentException('Unsupported Autom8 language: '.$language);
        }

        if (!in_array($categoryIntent, ['utility', 'marketing'], true)) {
            throw new InvalidArgumentException('Invalid category_intent: '.$categoryIntent);
        }

        $this->slugRegistry->assertVariables($slug, $variables);

        $resolved = $this->templateResolver->resolve($channel, $slug, $language, $categoryIntent);

        if ($resolved['category_intent'] === 'marketing' && !$this->marketingConsent->hasMarketingOptIn($channel->organization_id, $recipientE164)) {
            throw new Autom8SendBlockedException('Marketing consent required for recipient.');
        }

        $idempotencyKey ??= (string) Str::ulid();
        $correlationId = (string) Str::ulid();
        $consentRef ??= (string) Str::ulid();

        $payload = [
            'type' => $slug,
            'template_slug' => $resolved['template_slug'],
            'language' => $language,
            'category_intent' => $resolved['category_intent'],
            'variables' => $variables,
            'recipient' => $recipientE164,
            'campus_key' => $campusKey,
            'consent_ref' => $consentRef,
        ];

        if ($broadcastId !== null) {
            $payload['broadcast_id'] = $broadcastId;
        }

        return DB::transaction(function () use (
            $channel,
            $slug,
            $payload,
            $idempotencyKey,
            $correlationId,
            $resolved,
        ): Autom8OutboxEvent {
            $existing = Autom8OutboxEvent::query()
                ->where('tenant_whatsapp_channel_id', $channel->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $outbox = Autom8OutboxEvent::query()->create([
                'tenant_whatsapp_channel_id' => $channel->id,
                'idempotency_key' => $idempotencyKey,
                'correlation_id' => $correlationId,
                'event_type' => $slug,
                'payload' => $payload,
                'resolution_warnings' => $resolved['warnings'],
                'status' => Autom8OutboxStatus::Pending,
            ]);

            DeliverAutom8OutboxEvent::dispatch($outbox->id);

            return $outbox;
        });
    }
}
