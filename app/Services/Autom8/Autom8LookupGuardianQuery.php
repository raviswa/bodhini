<?php

namespace App\Services\Autom8;

use App\Models\Organization;
use App\Models\ParentRecord;
use App\Models\ProgramParticipation;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\ParentApi\ParentApiPhone;
use App\Services\ParentApi\ParentMenuCapabilities;
use App\Services\PublicSchool\PublicSchoolCatalog;
use Illuminate\Support\Str;

class Autom8LookupGuardianQuery
{
    public function __construct(
        private ParentMenuCapabilities $menuCapabilities,
        private ParentApiPhone $phones,
        private PublicSchoolCatalog $catalog,
    ) {}

    /**
     * @return array{phone: string, status: string, audience: string, locale?: string, capabilities?: list<string>, form_urls?: array<string, string>|null, portal_areas?: list<array{key: string, label: string, href: string}>, children: list<array{child_id: string, first_name: string, programme_types: list<string>, menu_capabilities: list<string>}>}
     */
    public function lookup(Organization $organization, TenantWhatsappChannel $channel, string $phoneE164): array
    {
        $school = $this->campus($organization, $channel);
        $guardian = User::query()->whereIn('phone', $this->phones->variants($phoneE164))->first();

        $parentRecord = $guardian?->parentRecord;
        if ($guardian === null || !$parentRecord instanceof ParentRecord) {
            return $this->prospect($phoneE164, $school);
        }

        $learnerIds = $parentRecord->students()->pluck('users.id');

        $schoolIds = $organization->schools()->pluck('id');

        $enrollments = StudentRecord::query()
            ->attending()
            ->whereIn('user_id', $learnerIds)
            ->whereIn('school_id', $schoolIds)
            ->with(['user:id,name', 'school'])
            ->get();

        if ($enrollments->isEmpty()) {
            return $this->withForms($school, [
                'phone' => $phoneE164,
                'status' => 'unlinked',
                'audience' => 'outsider',
                'locale' => 'en',
                'capabilities' => ['faq', 'talk_to_school', 'tour_booking'],
                'children' => [],
            ]);
        }

        $children = $enrollments->map(function (StudentRecord $enrollment) use ($channel): array {
            $types = ProgramParticipation::query()
                ->where('student_record_id', $enrollment->id)
                ->with('program:id,type')
                ->get()
                ->map(fn ($participation) => $participation->program?->type?->value)
                ->filter()
                ->unique()
                ->values()
                ->all();

            return [
                'child_id' => (string) $enrollment->public_id,
                'first_name' => Str::before($enrollment->user->name ?? 'Child', ' '),
                'programme_types' => $types,
                'menu_capabilities' => $this->menuCapabilities->forEnrollment(
                    $enrollment,
                    $types,
                    $channel->canSendMessages(),
                ),
            ];
        })->values()->all();

        return $this->withForms($school, [
            'phone' => $phoneE164,
            'status' => 'matched',
            'audience' => 'parent',
            'children' => $children,
            'portal_areas' => $school !== null ? $this->catalog->parentForms($school) : [],
        ]);
    }

    /**
     * @return array{phone: string, status: string, audience: string, locale: string, capabilities: list<string>, children: list<array<string, mixed>>}
     */
    private function prospect(string $phoneE164, ?School $school): array
    {
        return $this->withForms($school, [
            'phone' => $phoneE164,
            'status' => 'unknown',
            'audience' => 'outsider',
            'locale' => 'en',
            'capabilities' => ['tour_booking', 'faq', 'talk_to_school'],
            'children' => [],
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function withForms(?School $school, array $payload): array
    {
        $payload['form_urls'] = $this->catalog->formUrls($school);

        return $payload;
    }

    private function campus(Organization $organization, TenantWhatsappChannel $channel): ?School
    {
        if ($channel->school_id !== null) {
            return $channel->school;
        }

        if (filled($channel->campus_key) && $channel->campus_key !== TenantWhatsappChannel::ORG_CAMPUS_KEY) {
            return School::query()
                ->where('organization_id', $organization->id)
                ->where('public_id', $channel->campus_key)
                ->first();
        }

        return $organization->schools()->orderBy('id')->first();
    }
}
