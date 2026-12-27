<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Models\WhatsappTemplateBinding;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SubmitWhatsappMarketingTemplate
{
    public function __construct(
        private Autom8PartnerClient $partnerClient,
        private SyncWhatsappMarketingTemplate $sync,
        private RecordAuditEvent $auditor,
    ) {}

    public function submit(
        Organization $organization,
        TenantWhatsappChannel $channel,
        ?User $actor = null,
    ): WhatsappTemplateBinding {
        if ((int) $channel->organization_id !== (int) $organization->id) {
            throw new InvalidArgumentException('This WhatsApp channel does not belong to the organization.');
        }

        if (!$channel->canSendMessages()) {
            throw new InvalidArgumentException('WhatsApp channel cannot submit a marketing template.');
        }

        $this->partnerClient->createAnnouncementMarketingTemplate(
            (string) $organization->public_id,
            (string) Str::ulid(),
            (string) Str::ulid(),
        );

        $binding = $this->sync->sync($organization, $channel, $actor);

        $this->auditor->record(
            action: AuditAction::WhatsappMarketingTemplateSubmitted,
            subject: $channel,
            context: [
                'slug' => SyncWhatsappMarketingTemplate::SLUG,
                'status' => $binding->status->value,
            ],
            actor: $actor,
        );

        return $binding;
    }
}
