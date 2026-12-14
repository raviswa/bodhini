<?php

namespace App\Services\Autom8;

use App\Models\Organization;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use Illuminate\Support\Str;

class Autom8LookupGuardianQuery
{
    /**
     * @return array{phone: string, children: list<array{child_id: string, first_name: string, programme_types: list<string>}>}
     */
    public function lookup(Organization $organization, TenantWhatsappChannel $channel, string $phoneE164): ?array
    {
        $guardian = User::query()->where('phone', $phoneE164)->first();

        if ($guardian === null || $guardian->parentRecord === null) {
            return null;
        }

        $learnerIds = $guardian->parentRecord->students()->pluck('users.id');

        $schoolIds = $organization->schools()->pluck('id');

        $enrollments = StudentRecord::query()
            ->attending()
            ->whereIn('user_id', $learnerIds)
            ->whereIn('school_id', $schoolIds)
            ->with('user:id,name')
            ->get();

        if ($enrollments->isEmpty()) {
            return null;
        }

        $children = $enrollments->map(function (StudentRecord $enrollment): array {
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
            ];
        })->values()->all();

        return [
            'phone' => $phoneE164,
            'children' => $children,
        ];
    }
}
