<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Contracts\Autom8\Autom8Client;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\AuditAction;
use App\Enums\WhatsappTemplateBindingStatus;
use App\Enums\WhatsappTemplateCategory;
use App\Models\Organization;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Models\WhatsappTemplateBinding;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SyncWhatsappMarketingTemplate
{
    public const SLUG = 'announcement_broadcast';

    public const LANGUAGE = 'en';

    public function __construct(
        private Autom8PartnerClient $partnerClient,
        private Autom8Client $client,
        private RecordAuditEvent $auditor,
    ) {}

    public function sync(
        Organization $organization,
        TenantWhatsappChannel $channel,
        ?User $actor = null,
    ): WhatsappTemplateBinding {
        if ((int) $channel->organization_id !== (int) $organization->id) {
            throw new InvalidArgumentException('This WhatsApp channel does not belong to the organization.');
        }

        if (!$channel->canSendMessages()) {
            throw new InvalidArgumentException('WhatsApp channel cannot refresh marketing templates.');
        }

        $listed = $this->partnerClient->listConnectionTemplates(
            (string) $organization->public_id,
            (string) Str::ulid(),
        );

        /** @var array<string, mixed>|null $announcement */
        $announcement = is_array($listed['announcement'] ?? null) ? $listed['announcement'] : null;

        $status = WhatsappTemplateBindingStatus::tryFrom((string) ($announcement['status'] ?? ''))
            ?? WhatsappTemplateBindingStatus::Pending;
        $category = WhatsappTemplateCategory::tryFrom((string) ($announcement['category'] ?? ''))
            ?? WhatsappTemplateCategory::Marketing;

        $binding = WhatsappTemplateBinding::query()->updateOrCreate(
            [
                'tenant_whatsapp_channel_id' => $channel->id,
                'system_slug' => self::SLUG,
                'language' => self::LANGUAGE,
            ],
            [
                'template_name' => (string) ($announcement['name'] ?? self::SLUG),
                'status' => $announcement === null ? WhatsappTemplateBindingStatus::Pending : $status,
                'category' => $category,
            ],
        );

        if (
            $announcement !== null
            && $binding->status === WhatsappTemplateBindingStatus::Approved
            && $binding->category === WhatsappTemplateCategory::Marketing
            && filled($channel->api_key)
            && filled($channel->autom8_channel_id)
        ) {
            $body = json_encode([
                'channel_id' => (string) $channel->autom8_channel_id,
                'slug' => self::SLUG,
                'language' => self::LANGUAGE,
                'template_name' => (string) $binding->template_name,
            ], JSON_THROW_ON_ERROR);

            $this->client->putTemplateBinding(
                (string) $channel->api_key,
                $body,
                (string) Str::ulid(),
                (string) Str::ulid(),
            );
        }

        $this->auditor->record(
            action: AuditAction::WhatsappMarketingTemplateSynced,
            subject: $channel,
            context: [
                'slug' => self::SLUG,
                'status' => $binding->status->value,
                'category' => $binding->category->value,
                'found' => $announcement !== null,
            ],
            actor: $actor,
        );

        return $binding->refresh();
    }
}
