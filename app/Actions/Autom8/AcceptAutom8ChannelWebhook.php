<?php

namespace App\Actions\Autom8;

use App\Jobs\ProcessAutom8WebhookEvent;
use App\Models\Autom8WebhookEvent;
use App\Models\TenantWhatsappChannel;
use Illuminate\Support\Facades\DB;

class AcceptAutom8ChannelWebhook
{
    /**
     * @param  array<string, mixed>  $envelope
     */
    public function accept(TenantWhatsappChannel $channel, array $envelope): Autom8WebhookEvent
    {
        $eventId = (string) ($envelope['event_id'] ?? '');
        $eventType = (string) ($envelope['event'] ?? '');

        return DB::transaction(function () use ($channel, $envelope, $eventId, $eventType): Autom8WebhookEvent {
            $existing = Autom8WebhookEvent::query()
                ->where('tenant_whatsapp_channel_id', $channel->id)
                ->where('autom8_event_id', $eventId)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $record = Autom8WebhookEvent::query()->create([
                'tenant_whatsapp_channel_id' => $channel->id,
                'autom8_event_id' => $eventId,
                'event_type' => $eventType,
                'payload' => $envelope,
                'received_at' => now(),
            ]);

            ProcessAutom8WebhookEvent::dispatch($record->id);

            return $record;
        });
    }
}
