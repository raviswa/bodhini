<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Contracts\Autom8\Autom8Client;
use App\Enums\AuditAction;
use App\Exceptions\InvalidValueException;
use App\Models\CampusKnowledgeBase;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\TenantWhatsappChannelResolver;
use Illuminate\Support\Str;

class SyncCampusKnowledgeBaseToAutom8
{
    public function __construct(
        private Autom8Client $client,
        private TenantWhatsappChannelResolver $channels,
        private RecordAuditEvent $auditor,
    ) {}

    /**
     * Save the campus FAQ and push it to the WhatsApp assistant.
     *
     * @param  list<array{question: string, answer: string}>  $faqEntries
     */
    public function sync(
        School $school,
        array $faqEntries,
        ?string $brochureMarkdown = null,
        ?User $actor = null,
    ): CampusKnowledgeBase {
        $organization = $school->organization()->first();
        $channel = $organization === null ? null : $this->channels->forCampus($organization, $school);

        if ($channel === null) {
            throw new InvalidValueException('This campus has no connected WhatsApp number to sync to.');
        }

        $knowledgeBase = CampusKnowledgeBase::query()->updateOrCreate(
            ['school_id' => $school->id],
            [
                'faq_entries' => $faqEntries,
                'brochure_markdown' => $brochureMarkdown,
            ],
        );

        $campusKey = TenantWhatsappChannel::campusKeyForSchool($school);

        $body = json_encode(array_filter([
            'channel_id' => (string) $channel->autom8_channel_id,
            'campus_key' => $campusKey,
            'faq' => $faqEntries,
            'brochure_markdown' => $brochureMarkdown,
        ], static fn ($value): bool => $value !== null), JSON_THROW_ON_ERROR);

        $this->client->putKnowledgeBase(
            (string) $channel->api_key,
            $campusKey,
            $body,
            (string) Str::ulid(),
            (string) Str::ulid(),
        );

        $knowledgeBase->forceFill(['last_synced_at' => now()])->save();

        $this->auditor->record(
            action: AuditAction::KnowledgeBaseSynced,
            subject: $knowledgeBase,
            context: ['entries' => count($faqEntries)],
            actor: $actor,
            school: $school,
        );

        return $knowledgeBase;
    }
}
