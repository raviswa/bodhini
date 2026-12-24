<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\AuditAction;
use App\Enums\WhatsappChannelStatus;
use App\Models\Organization;
use App\Models\TenantWhatsappChannel;
use App\Models\WhatsappConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChangeAutom8WhatsappNumber
{
    public function __construct(
        private Autom8PartnerClient $partnerClient,
        private MirrorAutom8WhatsappConnection $mirror,
        private RecordAuditEvent $audit,
    ) {}

    /**
     * @return array{connection: WhatsappConnection, export: array<string, mixed>}
     */
    public function change(Organization $organization): array
    {
        $previousNumber = WhatsappConnection::query()
            ->where('organization_id', $organization->id)
            ->first()
            ?->currentDisplayNumber();

        $result = $this->partnerClient->disconnectConnection(
            (string) $organization->public_id,
            '{}',
            (string) Str::ulid(),
            (string) Str::ulid(),
        );

        return DB::transaction(function () use ($organization, $result, $previousNumber): array {
            $connection = $this->mirror->mirror($organization, $result['connection']);

            TenantWhatsappChannel::query()
                ->where('organization_id', $organization->id)
                ->where('campus_key', TenantWhatsappChannel::ORG_CAMPUS_KEY)
                ->update([
                    'phone_number_id' => null,
                    'display_phone_number' => null,
                    'status' => WhatsappChannelStatus::Disconnected->value,
                    'connected_at' => null,
                ]);

            $this->audit->record(
                AuditAction::WhatsappNumberChangeStarted,
                $connection,
                [
                    'previous_display_phone_number' => $previousNumber,
                    'state' => $connection->state->value,
                ],
            );

            return [
                'connection' => $connection->refresh(),
                'export' => $result['export'],
            ];
        });
    }
}
