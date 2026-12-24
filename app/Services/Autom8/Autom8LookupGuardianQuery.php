<?php

namespace App\Services\Autom8;

use App\Models\Organization;
use App\Models\ParentRecord;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\ParentApi\ParentApiPhone;
use App\Services\ParentApi\ParentMenuCapabilities;
use Illuminate\Support\Str;

class Autom8LookupGuardianQuery
{
    public function __construct(
        private ParentMenuCapabilities $menuCapabilities,
        private ParentApiPhone $phones,
    ) {}

    /**
     * @return array{phone: string, children: list<array{child_id: string, first_name: string, programme_types: list<string>, menu_capabilities: list<string>}>}|null
     */
    public function lookup(Organization $organization, TenantWhatsappChannel $channel, string $phoneE164): ?array
    {
        $guardian = User::query()->whereIn('phone', $this->phones->variants($phoneE164))->first();

        $parentRecord = $guardian?->parentRecord;
        if ($guardian === null || !$parentRecord instanceof ParentRecord) {
            return null;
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
            return null;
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

        return [
            'phone' => $phoneE164,
            'children' => $children,
        ];
    }
}
