<?php

namespace App\Actions\Autom8;

use App\Contracts\Autom8\Autom8PartnerClient;
use App\Models\Autom8ConnectSession;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BeginAutom8WhatsappConnect
{
    public function __construct(
        private Autom8PartnerClient $partnerClient,
        private EnsureTenantWhatsappChannel $ensureChannel,
    ) {}

    public function begin(
        Organization $organization,
        User $admin,
        TenantWhatsappChannel $channel,
        ?School $campus = null,
    ): Autom8ConnectSession {
        if ((int) $channel->organization_id !== (int) $organization->id) {
            throw new InvalidArgumentException('Channel does not belong to this organization.');
        }

        $displayName = $campus?->name ?? $organization->name;

        return DB::transaction(function () use ($organization, $admin, $channel, $campus, $displayName): Autom8ConnectSession {
            $state = Str::random(64);

            $payload = [
                'partner' => (string) config('autom8.partner'),
                'external_org_id' => $organization->public_id,
                'campus_key' => $channel->campus_key,
                'state' => $state,
                'display_name' => $displayName,
            ];

            $bodyJson = json_encode($payload, JSON_THROW_ON_ERROR);
            $idempotencyKey = (string) Str::ulid();
            $correlationId = (string) Str::ulid();

            $remote = $this->partnerClient->createConnectSession($bodyJson, $idempotencyKey, $correlationId);

            return Autom8ConnectSession::query()->create([
                'organization_id' => $organization->id,
                'school_id' => $campus?->id,
                'tenant_whatsapp_channel_id' => $channel->id,
                'campus_key' => $channel->campus_key,
                'state' => $state,
                'admin_user_id' => $admin->id,
                'autom8_connect_session_id' => $remote['connect_session_id'],
                'connect_url' => $remote['connect_url'],
                'expires_at' => $remote['expires_at'],
            ]);
        });
    }

    public function beginOrgDefault(Organization $organization, User $admin): Autom8ConnectSession
    {
        $channel = $this->ensureChannel->forOrganizationDefault($organization);

        return $this->begin($organization, $admin, $channel);
    }

    public function beginForCampus(Organization $organization, School $campus, User $admin): Autom8ConnectSession
    {
        if ((int) $campus->organization_id !== (int) $organization->id) {
            throw new InvalidArgumentException('Campus does not belong to this organization.');
        }

        $channel = $this->ensureChannel->forCampus($campus);

        return $this->begin($organization, $admin, $channel, $campus);
    }
}
