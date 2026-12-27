<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Exceptions\Autom8SendBlockedException;
use App\Exceptions\InvalidValueException;
use App\Models\Organization;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8MarketingConsentChecker;
use App\Services\Autom8\Autom8TemplateSendResolver;
use App\Services\Autom8\EducationMarketingQuietHours;
use Illuminate\Support\Str;

/**
 * Queue one marketing WhatsApp message to opted-in guardians of a campus.
 *
 * Unknown consent and any opt-out on the organization block the send.
 * Quiet hours refuse the whole broadcast.
 */
class SendOrganizationMarketingBroadcast
{
    private const SLUG = 'announcement_broadcast';

    public function __construct(
        private EnqueueAutom8PartnerEvent $enqueue,
        private PreviewOrganizationMarketingBroadcast $preview,
        private Autom8MarketingConsentChecker $consent,
        private Autom8TemplateSendResolver $templates,
        private EducationMarketingQuietHours $quietHours,
        private RecordAuditEvent $auditor,
    ) {}

    /**
     * @return array{queued: int, skipped: int, broadcast_id: string, staff_only: bool}
     *
     * @throws InvalidValueException when the channel cannot send marketing, or quiet hours are in force
     */
    public function send(
        Organization $organization,
        TenantWhatsappChannel $channel,
        School $school,
        string $headline,
        string $body,
        ?User $actor = null,
    ): array {
        if ((int) $channel->organization_id !== (int) $organization->id
            || (int) $school->organization_id !== (int) $organization->id) {
            throw new InvalidValueException('This campus does not belong to the organization.');
        }

        if (!$channel->canSendMessages() || !$channel->marketing_module_enabled) {
            throw new InvalidValueException('This WhatsApp channel cannot send marketing messages.');
        }

        if ($this->quietHours->isQuiet($organization)) {
            throw new InvalidValueException('Marketing messages wait until 08:00. Quiet hours run from 21:00 to 08:00.');
        }

        $headline = Str::limit(trim($headline), 120, '');
        $body = Str::limit(trim(preg_replace('/\s+/u', ' ', $body) ?? ''), 900, '');

        if ($headline === '' || $body === '') {
            throw new InvalidValueException('Write a headline and a message before sending.');
        }

        $resolved = $this->templates->resolve($channel, self::SLUG, 'en', 'marketing');

        if ($resolved['category_intent'] !== 'marketing' || $resolved['warnings'] !== []) {
            throw new InvalidValueException('Submit and wait for Meta to approve the announcement marketing template before sending a campaign.');
        }

        $preview = $this->preview->preview($organization, $channel, $school);
        $broadcastId = (string) Str::ulid();
        $queued = 0;
        $skipped = $preview['excluded_consent'] + $preview['excluded_caps'] + $preview['excluded_quiet_hours'];

        foreach ($preview['recipients'] as $contact) {
            $recipient = $contact['phone'];

            if ($this->consent->isOptedOut($organization->id, $recipient)
                || !$this->consent->hasMarketingOptIn($organization->id, $recipient)) {
                $skipped++;

                continue;
            }

            try {
                $this->enqueue->enqueue(
                    $channel,
                    self::SLUG,
                    'en',
                    $recipient,
                    $school->public_id,
                    [
                        'guardian_name' => $contact['name'] !== '' ? $contact['name'] : 'Guardian',
                        'headline' => $headline,
                        'body' => $body,
                    ],
                    strtoupper(substr(hash('sha256', 'marketing_broadcast:'.$broadcastId.':'.$recipient), 0, 26)),
                    'marketing',
                    $broadcastId,
                );
                $queued++;
            } catch (Autom8SendBlockedException) {
                $skipped++;
            }
        }

        $this->auditor->record(
            action: AuditAction::MarketingBroadcastQueued,
            subject: $channel,
            context: [
                'broadcast_id' => $broadcastId,
                'campus_key' => $school->public_id,
                'queued' => $queued,
                'skipped' => $skipped,
                'staff_only' => $preview['staff_only'],
            ],
            actor: $actor,
            school: $school,
        );

        return [
            'queued' => $queued,
            'skipped' => $skipped,
            'broadcast_id' => $broadcastId,
            'staff_only' => $preview['staff_only'],
        ];
    }
}
