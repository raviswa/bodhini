<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\WhatsappConnection;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SendAutom8WhatsappTest
{
    public function __construct(
        private Autom8PartnerClient $partnerClient,
        private MirrorAutom8WhatsappConnection $mirror,
        private RecordAuditEvent $audit,
    ) {}

    public function send(Organization $organization): WhatsappConnection
    {
        $connection = WhatsappConnection::query()
            ->where('organization_id', $organization->id)
            ->first();

        if ($connection === null || $connection->phone_numbers === []) {
            throw new InvalidArgumentException('Register the WhatsApp number before sending a test message.');
        }

        $remote = $this->partnerClient->testSendConnection(
            (string) $organization->public_id,
            '{}',
            (string) Str::ulid(),
            (string) Str::ulid(),
        );

        $mirrored = $this->mirror->mirror($organization, $remote);

        $this->audit->record(
            AuditAction::WhatsappConnectTestSent,
            $mirrored,
            [
                'state' => $mirrored->state->value,
                'test_send_succeeded' => $mirrored->test_send_succeeded,
            ],
        );

        return $mirrored;
    }
}
