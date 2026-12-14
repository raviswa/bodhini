<?php

namespace App\Actions\Autom8;

use App\Contracts\Autom8\Autom8Client;
use App\Models\Autom8ChannelUsageSnapshot;
use App\Models\Organization;
use App\Models\TenantWhatsappChannel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class SyncAutom8ChannelUsage
{
    public function __construct(private Autom8Client $client) {}

    public function syncOrganization(Organization $organization, ?Carbon $from = null, ?Carbon $to = null): int
    {
        $from ??= now()->subDays(30)->startOfDay();
        $to ??= now()->startOfDay();

        $synced = 0;

        $channels = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->whereNotNull('api_key')
            ->get();

        foreach ($channels as $channel) {
            if (!$channel->canSendMessages()) {
                continue;
            }

            $this->syncChannel($channel, $from, $to);
            $synced++;
        }

        return $synced;
    }

    public function syncChannel(TenantWhatsappChannel $channel, Carbon $from, Carbon $to): Autom8ChannelUsageSnapshot
    {
        $report = $this->client->fetchUsage(
            (string) $channel->api_key,
            $from->toDateString(),
            $to->toDateString(),
            $channel->isOrgDefault() ? null : $channel->campus_key,
            (string) Str::ulid(),
        );

        $snapshot = Autom8ChannelUsageSnapshot::query()->updateOrCreate(
            [
                'tenant_whatsapp_channel_id' => $channel->id,
                'period_from' => $from->toDateString(),
                'period_to' => $to->toDateString(),
            ],
            [
                'usage_payload' => $report,
                'synced_at' => now(),
            ],
        );

        $channel->last_usage_synced_at = now();
        $channel->save();

        return $snapshot;
    }
}
