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
use Throwable;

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

        $body = json_encode([
            'documents' => $this->documentsFor($faqEntries, $brochureMarkdown),
        ], JSON_THROW_ON_ERROR);

        try {
            $this->client->putKnowledgeBase(
                (string) $channel->api_key,
                $campusKey,
                $body,
                (string) Str::ulid(),
                (string) Str::ulid(),
            );
        } catch (Throwable $exception) {
            report($exception);

            throw new InvalidValueException('The FAQ was saved on this campus, but it could not be sent to the WhatsApp assistant. Try again.');
        }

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

    /**
     * @param  list<array{question: string, answer: string}>  $faqEntries
     * @return list<array{slug: string, title: string, locale: string, body: string, content_hash: string}>
     */
    private function documentsFor(array $faqEntries, ?string $brochureMarkdown): array
    {
        $documents = [];
        $faqBody = collect($faqEntries)
            ->map(fn (array $entry): string => 'Q: '.$entry['question']."\n".'A: '.$entry['answer'])
            ->implode("\n\n");

        if ($faqBody !== '') {
            $documents[] = $this->document('campus_faq', 'Campus FAQ', $faqBody);
        }

        $brochure = trim((string) $brochureMarkdown);
        if ($brochure !== '') {
            $documents[] = $this->document('brochure', 'Brochure', $brochure);
        }

        return $documents;
    }

    /**
     * @return array{slug: string, title: string, locale: string, body: string, content_hash: string}
     */
    private function document(string $slug, string $title, string $body): array
    {
        return [
            'slug' => $slug,
            'title' => $title,
            'locale' => 'en',
            'body' => $body,
            'content_hash' => 'sha256:'.hash('sha256', $body),
        ];
    }
}
