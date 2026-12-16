<?php

namespace App\Services\Programmes;

use App\Enums\ParticipationStatus;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use Illuminate\Support\Facades\DB;

/**
 * Keep one primary programme place per enrolment.
 *
 * Primary defaults to the earliest active (then running) participation and
 * auto-promotes when the primary ends.
 */
class ParticipationPrimary
{
    public function reconcile(StudentRecord $enrollment): void
    {
        DB::transaction(function () use ($enrollment): void {
            $places = ProgramParticipation::query()
                ->where('student_record_id', $enrollment->id)
                ->orderBy('starts_on')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($places->isEmpty()) {
                return;
            }

            $active = $places->first(
                fn (ProgramParticipation $place): bool => $place->status === ParticipationStatus::Active,
            );
            $running = $places->first(
                fn (ProgramParticipation $place): bool => $place->status->isRunning(),
            );
            /** @var ProgramParticipation $chosen */
            $chosen = $active ?? $running ?? $places->first(
                fn (ProgramParticipation $place): bool => $place->is_primary,
            ) ?? $places->first();

            foreach ($places as $place) {
                $shouldBePrimary = $place->id === $chosen->id;

                if ((bool) $place->is_primary !== $shouldBePrimary) {
                    $place->forceFill(['is_primary' => $shouldBePrimary])->save();
                }
            }
        });
    }

    public function makePrimary(ProgramParticipation $participation): void
    {
        if (!$participation->status->isRunning()) {
            return;
        }

        DB::transaction(function () use ($participation): void {
            ProgramParticipation::query()
                ->where('student_record_id', $participation->student_record_id)
                ->where('is_primary', true)
                ->whereKeyNot($participation->id)
                ->update(['is_primary' => false]);

            $participation->forceFill(['is_primary' => true])->save();
        });
    }
}
