<?php

namespace App\Actions\Autom8;

use App\Enums\AuditAction;
use App\Enums\Autom8OutboxStatus;
use App\Enums\Role;
use App\Exceptions\InvalidValueException;
use App\Models\AuditEvent;
use App\Models\Autom8OutboxEvent;
use App\Models\Organization;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8MarketingAudienceContactBuilder;
use App\Services\Autom8\Autom8MarketingConsentChecker;
use App\Services\Autom8\EducationMarketingQuietHours;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PreviewOrganizationMarketingBroadcast
{
    public const ESTIMATED_MARKETING_COST_INR = 0.7846;

    public const WEEKLY_CAP = 2;

    public function __construct(
        private Autom8MarketingAudienceContactBuilder $contacts,
        private Autom8MarketingConsentChecker $consent,
        private EducationMarketingQuietHours $quietHours,
        private ParentApiPhone $phones,
    ) {}

    /**
     * @return array{
     *     staff_only: bool,
     *     audience_size: int,
     *     excluded_consent: int,
     *     excluded_quiet_hours: int,
     *     excluded_caps: int,
     *     estimated_cost_inr: float,
     *     recipients: list<array{phone: string, name: string}>
     * }
     */
    public function preview(
        Organization $organization,
        TenantWhatsappChannel $channel,
        School $school,
    ): array {
        if ((int) $channel->organization_id !== (int) $organization->id
            || (int) $school->organization_id !== (int) $organization->id) {
            throw new InvalidValueException('This campus does not belong to the organization.');
        }

        $staffOnly = $this->isFirstLiveCampaign($organization);
        $candidates = $staffOnly
            ? $this->staffCandidates($school)
            : $this->guardianCandidates($organization, $school);

        $excludedConsent = 0;
        $excludedCaps = 0;
        $eligible = [];

        foreach ($candidates as $candidate) {
            $recipient = $this->phones->normalize($candidate['phone']);

            if ($recipient === ''
                || $this->consent->isOptedOut($organization->id, $recipient)
                || !$this->consent->hasMarketingOptIn($organization->id, $recipient)) {
                $excludedConsent++;

                continue;
            }

            if ($this->marketingSendsThisWeek($channel, $recipient) >= self::WEEKLY_CAP) {
                $excludedCaps++;

                continue;
            }

            $eligible[] = [
                'phone' => $recipient,
                'name' => $candidate['name'],
            ];
        }

        $quiet = $this->quietHours->isQuiet($organization);
        $excludedQuiet = $quiet ? count($eligible) : 0;
        $recipients = $quiet ? [] : $eligible;

        return [
            'staff_only' => $staffOnly,
            'audience_size' => count($recipients),
            'excluded_consent' => $excludedConsent,
            'excluded_quiet_hours' => $excludedQuiet,
            'excluded_caps' => $excludedCaps,
            'estimated_cost_inr' => round(count($recipients) * self::ESTIMATED_MARKETING_COST_INR, 2),
            'recipients' => $recipients,
        ];
    }

    public function isFirstLiveCampaign(Organization $organization): bool
    {
        $schoolIds = $organization->schools()->pluck('id');

        return !AuditEvent::query()
            ->whereIn('school_id', $schoolIds)
            ->where('action', AuditAction::MarketingBroadcastQueued)
            ->exists();
    }

    /**
     * @return list<array{phone: string, name: string}>
     */
    private function guardianCandidates(Organization $organization, School $school): array
    {
        $optedIn = $this->contacts->buildForCampus($organization, $school);
        $seen = [];
        $candidates = [];

        foreach ($optedIn as $contact) {
            $seen[$contact['phone']] = true;
            $candidates[] = ['phone' => $contact['phone'], 'name' => $contact['name']];
        }

        $learnerUserIds = StudentRecord::query()
            ->attending()
            ->where('school_id', $school->id)
            ->pluck('user_id');

        if ($learnerUserIds->isEmpty()) {
            return $candidates;
        }

        $guardianUserIds = DB::table('parent_record_user')
            ->join('parent_records', 'parent_records.id', '=', 'parent_record_user.parent_record_id')
            ->whereIn('parent_record_user.user_id', $learnerUserIds)
            ->pluck('parent_records.user_id');

        $guardians = User::query()
            ->whereIn('id', $guardianUserIds)
            ->whereNotNull('phone')
            ->get(['id', 'name', 'phone']);

        foreach ($guardians as $guardian) {
            $phone = (string) $guardian->phone;
            if (isset($seen[$phone])) {
                continue;
            }
            $candidates[] = [
                'phone' => $phone,
                'name' => mb_substr((string) $guardian->name, 0, 80),
            ];
        }

        return $candidates;
    }

    /**
     * @return list<array{phone: string, name: string}>
     */
    private function staffCandidates(School $school): array
    {
        return User::query()
            ->ofSchool($school)
            ->whereNotNull('phone')
            ->whereDoesntHave('roles', function (Builder $roles): void {
                $roles->whereIn('name', [Role::Student->value, Role::Parent->value]);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'phone'])
            ->map(fn (User $user): array => [
                'phone' => (string) $user->phone,
                'name' => mb_substr((string) $user->name, 0, 80),
            ])
            ->all();
    }

    private function marketingSendsThisWeek(TenantWhatsappChannel $channel, string $recipient): int
    {
        return Autom8OutboxEvent::query()
            ->where('tenant_whatsapp_channel_id', $channel->id)
            ->where('created_at', '>=', now()->subDays(7))
            ->whereIn('status', [
                Autom8OutboxStatus::Pending,
                Autom8OutboxStatus::Delivering,
                Autom8OutboxStatus::Delivered,
            ])
            ->get(['payload'])
            ->filter(function (Autom8OutboxEvent $event) use ($recipient): bool {
                $payload = $event->payload;

                return ($payload['category_intent'] ?? null) === 'marketing'
                    && ($payload['recipient'] ?? null) === $recipient;
            })
            ->count();
    }
}
