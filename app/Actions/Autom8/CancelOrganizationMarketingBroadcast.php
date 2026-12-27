<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\Autom8OutboxStatus;
use App\Models\Autom8OutboxEvent;
use App\Models\Organization;
use App\Models\TenantWhatsappChannel;
use App\Models\User;

class CancelOrganizationMarketingBroadcast
{
    public function __construct(private RecordAuditEvent $auditor) {}

    public function cancel(Organization $organization, TenantWhatsappChannel $channel, ?User $actor = null): int
    {
        $cancelled = 0;

        $events = Autom8OutboxEvent::query()
            ->where('tenant_whatsapp_channel_id', $channel->id)
            ->whereIn('status', [Autom8OutboxStatus::Pending, Autom8OutboxStatus::Delivering])
            ->get();

        foreach ($events as $event) {
            if (($event->payload['category_intent'] ?? null) !== 'marketing') {
                continue;
            }

            $event->status = Autom8OutboxStatus::Skipped;
            $event->last_error = 'cancelled_by_staff';
            $event->save();
            $cancelled++;
        }

        $this->auditor->record(
            action: AuditAction::MarketingBroadcastCancelled,
            subject: $channel,
            context: [
                'cancelled' => $cancelled,
                'organization_id' => $organization->id,
            ],
            actor: $actor,
        );

        return $cancelled;
    }
}
