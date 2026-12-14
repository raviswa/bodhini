<?php

namespace App\Jobs;

use App\Actions\Autom8\ProcessAutom8WebhookEnvelope;
use App\Models\Autom8WebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessAutom8WebhookEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $webhookEventId) {}

    public function handle(ProcessAutom8WebhookEnvelope $processor): void
    {
        $webhook = Autom8WebhookEvent::query()->find($this->webhookEventId);

        if ($webhook === null) {
            return;
        }

        try {
            $processor->process($webhook);
        } catch (Throwable $exception) {
            $webhook->processing_error = $exception->getMessage();
            $webhook->save();

            throw $exception;
        }
    }
}
