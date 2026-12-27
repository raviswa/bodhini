<?php

namespace App\Actions\Autom8;

use App\Actions\Admissions\AdmissionLeadIntent;
use App\Actions\Admissions\ApplyAutom8AdmissionStageChange;
use App\Actions\Admissions\RecordAutom8AdmissionLead;
use App\Enums\WhatsappChannelStatus;
use App\Enums\WhatsappTemplateBindingStatus;
use App\Enums\WhatsappTemplateCategory;
use App\Models\Autom8OutboxEvent;
use App\Models\Autom8WebhookEvent;
use App\Models\GuardianMarketingConsent;
use App\Models\Organization;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\WhatsappTemplateBinding;
use App\Services\Autom8\Autom8CampusKeyResolver;
use InvalidArgumentException;

class ProcessAutom8WebhookEnvelope
{
    public function __construct(
        private Autom8CampusKeyResolver $campusResolver,
        private RecordAutom8AdmissionLead $recordLead,
        private RecordAutom8StudentLeaveRequest $recordLeave,
        private RecordGuardianMarketingConsent $recordConsent,
        private RecordAutom8HandoffRequest $recordHandoff,
        private ApplyAutom8AdmissionStageChange $applyStageChange,
        private AdmissionLeadIntent $admissionLeadIntent,
    ) {}

    public function process(Autom8WebhookEvent $webhook): void
    {
        if ($webhook->processed_at !== null) {
            return;
        }

        /** @var array<string, mixed> $envelope */
        $envelope = $webhook->payload;
        $channel = $webhook->channel()->firstOrFail();
        $organization = $channel->organization()->firstOrFail();

        $workspaceId = (string) ($envelope['workspace_id'] ?? '');
        $channelId = (string) ($envelope['channel_id'] ?? '');

        if ($channel->autom8_workspace_id !== null && $workspaceId !== '' && $channel->autom8_workspace_id !== $workspaceId) {
            throw new InvalidArgumentException('workspace_mismatch');
        }

        if ($channel->autom8_channel_id !== null && $channelId !== '' && $channel->autom8_channel_id !== $channelId) {
            throw new InvalidArgumentException('channel_mismatch');
        }

        $event = (string) ($envelope['event'] ?? '');
        /** @var array<string, mixed> $data */
        $data = $envelope['data'] ?? [];
        $campusKey = (string) ($envelope['campus_key'] ?? $channel->campus_key);

        match ($event) {
            'channel.status_updated' => $this->handleChannelStatus($channel, $data),
            'lead.captured' => $this->handleLead($organization, $channel, $campusKey, $webhook, $data),
            'lead.stage_change_requested' => $this->applyStageChange->apply($organization, $data),
            'leave.requested' => $this->handleLeave($organization, $channel, $campusKey, $webhook, $data),
            'message.status' => $this->handleMessageStatus($channel, $data),
            'consent.opt_in' => $this->handleConsentOptIn($organization, $data),
            'consent.opt_out' => $this->handleConsentOptOut($organization, $data),
            'handoff.requested' => $this->handleHandoff($organization, $campusKey, $webhook, $data),
            default => null,
        };

        $webhook->processed_at = now();
        $webhook->processing_error = null;
        $webhook->save();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleChannelStatus(TenantWhatsappChannel $channel, array $data): void
    {
        if (isset($data['status']) && is_string($data['status'])) {
            $status = WhatsappChannelStatus::tryFrom($data['status']);

            if ($status !== null) {
                $channel->status = $status;
            }
        }

        foreach (['quality_rating', 'messaging_limit'] as $field) {
            if (array_key_exists($field, $data) && is_string($data[$field])) {
                $channel->{$field === 'messaging_limit' ? 'messaging_limit_tier' : $field} = $data[$field];
            }
        }

        if (isset($data['slug'], $data['language'], $data['meta_status'])) {
            $metaCategory = isset($data['meta_category']) && is_string($data['meta_category'])
                ? WhatsappTemplateCategory::tryFrom($data['meta_category'])
                : null;
            $status = WhatsappTemplateBindingStatus::tryFrom((string) $data['meta_status'])
                ?? WhatsappTemplateBindingStatus::Pending;

            WhatsappTemplateBinding::query()->updateOrCreate(
                [
                    'tenant_whatsapp_channel_id' => $channel->id,
                    'system_slug' => (string) $data['slug'],
                    'language' => (string) $data['language'],
                ],
                [
                    'status' => $status,
                    'category' => $metaCategory ?? WhatsappTemplateCategory::Utility,
                ],
            );
        }

        $channel->save();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleLead(
        Organization $organization,
        TenantWhatsappChannel $channel,
        string $campusKey,
        Autom8WebhookEvent $webhook,
        array $data,
    ): void {
        $campusKey = filled($channel->campus_key) ? (string) $channel->campus_key : $campusKey;
        $school = $this->campusResolver->schoolForCampusKey($organization, $campusKey);

        if ($school === null) {
            throw new InvalidArgumentException('campus_not_found');
        }

        $intent = isset($data['intent']) && is_string($data['intent']) ? $data['intent'] : null;

        if (!$this->admissionLeadIntent->qualifies($intent)) {
            return;
        }

        $contactName = (string) ($data['parent_name'] ?? $data['name'] ?? 'Prospect');

        $this->recordLead->upsert($school, $webhook->autom8_event_id, [
            'contact_phone' => (string) ($data['phone'] ?? ''),
            'contact_name' => $contactName !== '' ? $contactName : 'Prospect',
            'child_name' => $data['child_name'] ?? null,
            'notes' => $data['note'] ?? null,
            'intent' => $intent,
            'visit_at' => $data['visit_at'] ?? $data['preferred_slot'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleLeave(
        Organization $organization,
        TenantWhatsappChannel $channel,
        string $campusKey,
        Autom8WebhookEvent $webhook,
        array $data,
    ): void {
        $school = $this->campusResolver->schoolForCampusKey($organization, $campusKey);

        if ($school === null) {
            throw new InvalidArgumentException('campus_not_found');
        }

        $childId = (string) ($data['child_id'] ?? '');

        $enrollment = StudentRecord::query()
            ->where('public_id', $childId)
            ->where('school_id', $school->id)
            ->first();

        if ($enrollment === null) {
            throw new InvalidArgumentException('child_not_in_campus');
        }

        $this->recordLeave->record(
            $school,
            $enrollment,
            $webhook->autom8_event_id,
            (string) ($data['guardian_phone'] ?? ''),
            (string) ($data['leave_date'] ?? $data['leave_from'] ?? ''),
            isset($data['note']) ? (string) $data['note'] : null,
            isset($data['leave_until']) ? (string) $data['leave_until'] : null,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleHandoff(
        Organization $organization,
        string $campusKey,
        Autom8WebhookEvent $webhook,
        array $data,
    ): void {
        $school = $this->campusResolver->schoolForCampusKey($organization, $campusKey);

        if ($school === null) {
            throw new InvalidArgumentException('campus_not_found');
        }

        $phone = (string) ($data['phone'] ?? $data['guardian_phone'] ?? '');

        if ($phone === '') {
            throw new InvalidArgumentException('handoff_phone_missing');
        }

        $childId = (string) ($data['child_id'] ?? '');
        $enrollment = $childId === ''
            ? null
            : StudentRecord::query()
                ->where('public_id', $childId)
                ->where('school_id', $school->id)
                ->first();

        $this->recordHandoff->record(
            $school,
            $organization,
            $webhook->autom8_event_id,
            $phone,
            isset($data['reason']) ? (string) $data['reason'] : null,
            isset($data['session_id']) ? (string) $data['session_id'] : null,
            $enrollment,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleConsentOptIn(Organization $organization, array $data): void
    {
        $phone = (string) ($data['phone'] ?? '');

        if ($phone === '') {
            return;
        }

        $this->recordConsent->recordOptIn(
            $organization,
            $phone,
            (string) ($data['source'] ?? 'whatsapp'),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleConsentOptOut(Organization $organization, array $data): void
    {
        $phone = (string) ($data['phone'] ?? '');

        if ($phone === '') {
            return;
        }

        $this->recordConsent->recordOptOut(
            $organization,
            $phone,
            (string) ($data['scope'] ?? 'marketing'),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function handleMessageStatus(TenantWhatsappChannel $channel, array $data): void
    {
        $messageId = (string) ($data['message_id'] ?? '');

        if ($messageId === '') {
            return;
        }

        Autom8OutboxEvent::query()
            ->where('tenant_whatsapp_channel_id', $channel->id)
            ->where('autom8_message_id', $messageId)
            ->update([
                'last_error' => isset($data['status']) ? 'delivery:'.(string) $data['status'] : null,
            ]);

        $recipient = (string) ($data['recipient'] ?? '');
        if ($recipient !== '' && isset($data['status'])) {
            GuardianMarketingConsent::query()
                ->where('organization_id', $channel->organization_id)
                ->where('phone_e164', $recipient)
                ->update([
                    'last_delivery_status' => (string) $data['status'],
                    'last_delivery_at' => now(),
                ]);
        }
    }
}
