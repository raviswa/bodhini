<?php

namespace App\Jobs;

use App\Contracts\Autom8\Autom8Client;
use App\Enums\Autom8OutboxStatus;
use App\Models\Autom8OutboxEvent;
use App\Services\Autom8\Autom8PartnerEventConflictException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class DeliverAutom8OutboxEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $outboxEventId) {}

    public function handle(Autom8Client $client): void
    {
        $event = Autom8OutboxEvent::query()
            ->with('channel')
            ->find($this->outboxEventId);

        if ($event === null) {
            return;
        }

        if ($event->status->isTerminal()) {
            return;
        }

        $channel = $event->channel;

        if ($channel === null || !$channel->canSendMessages()) {
            $event->status = Autom8OutboxStatus::Skipped;
            $event->last_error = 'channel_not_ready';
            $event->save();

            return;
        }

        $event->status = Autom8OutboxStatus::Delivering;
        $event->attempts++;
        $event->save();

        $bodyJson = json_encode($event->payload, JSON_THROW_ON_ERROR);

        try {
            $apiKey = (string) $channel->api_key;

            $result = $client->postPartnerEvent(
                $apiKey,
                $bodyJson,
                $event->idempotency_key,
                $event->correlation_id,
            );

            $event->autom8_message_id = $result->messageId;
            $event->status = Autom8OutboxStatus::Delivered;
            $event->delivered_at = now();
            $event->last_error = null;
            $event->save();
        } catch (Autom8PartnerEventConflictException $exception) {
            $event->status = Autom8OutboxStatus::Failed;
            $event->last_error = $exception->getMessage();
            $event->save();

            Log::warning('Autom8 outbox idempotency conflict', [
                'outbox_event_id' => $event->id,
                'idempotency_key' => $event->idempotency_key,
            ]);
        } catch (Throwable $exception) {
            $event->status = Autom8OutboxStatus::Pending;
            $event->last_error = $exception->getMessage();
            $event->save();

            throw $exception;
        }
    }
}
