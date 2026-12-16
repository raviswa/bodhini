<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Contracts\Autom8\Autom8Client;
use App\Enums\AuditAction;
use App\Enums\WhatsappHandoffStatus;
use App\Exceptions\InvalidValueException;
use App\Models\User;
use App\Models\WhatsappHandoffRequest;
use App\Services\Autom8\TenantWhatsappChannelResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReplyToWhatsappHandoff
{
    public function __construct(
        private Autom8Client $client,
        private TenantWhatsappChannelResolver $channels,
        private RecordAuditEvent $auditor,
    ) {}

    /**
     * Send the staff answer into the guardian's WhatsApp chat and close the request.
     */
    public function reply(WhatsappHandoffRequest $handoff, string $message, User $actor): WhatsappHandoffRequest
    {
        $message = trim($message);

        if ($message === '') {
            throw new InvalidValueException('Write a reply before sending it.');
        }

        return DB::transaction(function () use ($handoff, $message, $actor): WhatsappHandoffRequest {
            $locked = WhatsappHandoffRequest::query()->lockForUpdate()->findOrFail($handoff->id);

            if ($locked->status !== WhatsappHandoffStatus::Open) {
                throw new InvalidValueException('This request has already been answered.');
            }

            $school = $locked->school()->firstOrFail();
            $channel = $this->channels->forCampus($school->organization()->firstOrFail(), $school);

            if ($channel === null) {
                throw new InvalidValueException('This campus has no connected WhatsApp number to reply from.');
            }

            $body = json_encode(array_filter([
                'channel_id' => (string) $channel->autom8_channel_id,
                'session_id' => $locked->autom8_session_id,
                'recipient' => $locked->guardian_phone,
                'campus_key' => $channel->campus_key,
                'message' => $message,
            ], static fn ($value): bool => $value !== null), JSON_THROW_ON_ERROR);

            $this->client->postSessionMessage(
                (string) $channel->api_key,
                $body,
                'handoff-reply-'.$locked->id,
                (string) Str::ulid(),
            );

            $locked->forceFill([
                'status' => WhatsappHandoffStatus::Closed,
                'staff_reply' => $message,
                'answered_by' => $actor->id,
                'answered_at' => now(),
            ])->save();

            $this->auditor->record(
                action: AuditAction::WhatsappHandoffReplied,
                subject: $locked,
                actor: $actor,
                school: $locked->school_id,
            );

            return $locked;
        });
    }
}
