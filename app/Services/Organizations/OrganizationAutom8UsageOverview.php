<?php

namespace App\Services\Organizations;

use App\Models\Autom8ChannelUsageSnapshot;
use App\Models\Organization;
use App\Models\TenantWhatsappChannel;

class OrganizationAutom8UsageOverview
{
    /**
     * @return array{totals: array<string, int>, campuses: array<string, array<string, int>>}
     */
    public function forOrganization(Organization $organization): array
    {
        $totals = [
            'marketing' => 0,
            'utility' => 0,
            'authentication' => 0,
            'service' => 0,
            'failed' => 0,
            'free_service' => 0,
        ];

        $campuses = [];

        $channels = TenantWhatsappChannel::query()
            ->where('organization_id', $organization->id)
            ->get(['id', 'campus_key', 'school_id']);

        foreach ($channels as $channel) {
            $snapshot = Autom8ChannelUsageSnapshot::query()
                ->where('tenant_whatsapp_channel_id', $channel->id)
                ->orderByDesc('synced_at')
                ->first();

            if ($snapshot === null) {
                continue;
            }

            /** @var array{rows?: list<array<string, mixed>>} $payload */
            $payload = $snapshot->usage_payload;
            $row = $payload['rows'][0] ?? null;

            if (!is_array($row)) {
                continue;
            }

            $campusTotals = [];

            foreach (array_keys($totals) as $key) {
                $value = (int) ($row[$key] ?? 0);
                $totals[$key] += $value;
                $campusTotals[$key] = $value;
            }

            $campuses[$channel->campus_key] = $campusTotals;
        }

        return [
            'totals' => $totals,
            'campuses' => $campuses,
        ];
    }
}
