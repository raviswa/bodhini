<?php

namespace App\Actions\Notice;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Autom8\EnqueueAutom8PartnerEvent;
use App\Enums\AuditAction;
use App\Exceptions\Autom8SendBlockedException;
use App\Exceptions\InvalidValueException;
use App\Models\Notice;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Autom8\Autom8EventSlugRegistry;
use App\Services\Autom8\Autom8MarketingConsentChecker;
use App\Services\Autom8\TenantWhatsappChannelResolver;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Send a published notice to the guardians of the school's learners on WhatsApp.
 *
 * A guardian who opted out never receives it. A slug that Autom8 files as
 * marketing also needs a recorded opt-in. Running it twice queues nothing new,
 * because each guardian's message has a fixed idempotency key.
 */
class BroadcastNoticeToWhatsapp
{
    private const SLUG = 'announcement_broadcast';

    public function __construct(
        private TenantWhatsappChannelResolver $channels,
        private EnqueueAutom8PartnerEvent $enqueue,
        private Autom8MarketingConsentChecker $consent,
        private Autom8EventSlugRegistry $slugRegistry,
        private ParentApiPhone $phones,
        private RecordAuditEvent $auditor,
    ) {}

    /**
     * @return array{queued: int, skipped: int}
     *
     * @throws InvalidValueException when the notice is not published or the campus cannot send on WhatsApp
     */
    public function broadcast(Notice $notice, ?User $actor = null): array
    {
        if (!$notice->isPublished()) {
            throw new InvalidValueException('Publish the notice before sending it on WhatsApp.');
        }

        $school = School::query()->with('organization')->findOrFail($notice->school_id);
        $organization = $school->organization;
        $channel = $organization === null ? null : $this->channels->forCampus($organization, $school);

        if ($organization === null || $channel === null) {
            throw new InvalidValueException('This campus has no connected WhatsApp channel.');
        }

        $intent = $this->slugRegistry->definition(self::SLUG)['category_intent'];
        $broadcastId = (string) Str::ulid();
        $headline = Str::limit(trim($notice->title), 120, '');
        $body = $this->plainBody($notice);
        $queued = 0;
        $skipped = 0;

        foreach ($this->guardians($school) as $guardian) {
            $recipient = $this->phones->normalize((string) $guardian->phone);

            if ($recipient === '' || $this->consent->isOptedOut($organization->id, $recipient)
                || ($intent === 'marketing' && !$this->consent->hasMarketingOptIn($organization->id, $recipient))) {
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
                        'guardian_name' => (string) $guardian->name,
                        'headline' => $headline !== '' ? $headline : 'Notice',
                        'body' => $body !== '' ? $body : ($headline !== '' ? $headline : 'Notice'),
                    ],
                    strtoupper(substr(hash('sha256', 'notice_broadcast:'.$notice->id.':'.$recipient), 0, 26)),
                    $intent,
                    $broadcastId,
                );
                $queued++;
            } catch (Autom8SendBlockedException) {
                $skipped++;
            }
        }

        $this->auditor->record(
            action: AuditAction::NoticeBroadcastToWhatsapp,
            subject: $notice,
            context: ['broadcast_id' => $broadcastId, 'queued' => $queued, 'skipped' => $skipped],
            actor: $actor,
            school: $school,
        );

        return ['queued' => $queued, 'skipped' => $skipped];
    }

    /**
     * Get each guardian of an attending learner once, with a phone on file.
     *
     * @return Collection<int, User>
     */
    private function guardians(School $school): Collection
    {
        $learnerIds = StudentRecord::query()
            ->attending()
            ->where('school_id', $school->id)
            ->select('user_id');

        $guardianIds = DB::table('parent_record_user')
            ->join('parent_records', 'parent_records.id', '=', 'parent_record_user.parent_record_id')
            ->whereIn('parent_record_user.user_id', $learnerIds)
            ->select('parent_records.user_id');

        return User::query()
            ->whereIn('id', $guardianIds)
            ->whereNotNull('phone')
            ->orderBy('id')
            ->get(['id', 'name', 'phone']);
    }

    /**
     * WhatsApp template values hold one line of plain text.
     */
    private function plainBody(Notice $notice): string
    {
        $text = str_replace(['</p>', '</li>', '</h1>', '</h2>', '<br>', '<br/>', '<br />'], ' ', (string) $notice->content);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5);

        return Str::limit(trim(preg_replace('/\s+/u', ' ', $text) ?? ''), 900, '...');
    }
}
