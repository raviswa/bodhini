<?php

namespace App\Actions\Autom8;

use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\WhatsappChannelStatus;
use App\Models\Autom8ConnectSession;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ClaimAutom8WhatsappConnect
{
    public function __construct(private Autom8PartnerClient $partnerClient) {}

    public function claim(Autom8ConnectSession $session, User $admin): TenantWhatsappChannel
    {
        if ((int) $session->admin_user_id !== (int) $admin->id) {
            throw new InvalidArgumentException('Only the admin who started this connection may claim it.');
        }

        if (!$session->isClaimable()) {
            throw new InvalidArgumentException('This connection session cannot be claimed yet.');
        }

        $bodyJson = json_encode(['state' => $session->state], JSON_THROW_ON_ERROR);
        $connectSessionId = (string) $session->autom8_connect_session_id;

        return DB::transaction(function () use ($session, $bodyJson, $connectSessionId): TenantWhatsappChannel {
            $claimed = Autom8ConnectSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($claimed->claimed_at !== null) {
                throw new InvalidArgumentException('Credentials were already claimed.');
            }

            $remote = $this->partnerClient->claimConnectSession(
                $connectSessionId,
                $bodyJson,
                (string) Str::ulid(),
                (string) Str::ulid(),
            );

            $channel = TenantWhatsappChannel::query()->lockForUpdate()->findOrFail($claimed->tenant_whatsapp_channel_id);

            [$prefix] = $this->parseApiKeyPrefix($remote['api_key']);

            $channel->forceFill([
                'webhook_channel_uuid' => $remote['webhook_channel_uuid'],
                'autom8_workspace_id' => $remote['workspace_id'],
                'autom8_channel_id' => $remote['channel_id'],
                'api_key' => $remote['api_key'],
                'api_key_prefix' => $prefix,
                'webhook_secret_primary' => $remote['webhook_secret'],
                'webhook_secret_id' => $remote['webhook_secret_id'],
                'webhook_secret_primary_version' => 1,
                'webhook_secret_secondary' => null,
                'webhook_secret_secondary_version' => null,
                'status' => WhatsappChannelStatus::Connected,
                'connected_at' => now(),
                'disconnected_at' => null,
            ])->save();

            $claimed->forceFill(['claimed_at' => now()])->save();

            return $channel->refresh();
        });
    }

    /**
     * @return array{0: string}
     */
    private function parseApiKeyPrefix(string $apiKey): array
    {
        if (!str_starts_with($apiKey, 'a8k_')) {
            return ['unknown'];
        }

        $parts = explode('_', $apiKey, 3);

        return [$parts[1] ?? 'unknown'];
    }
}
