<?php

namespace App\Actions\School;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\SchoolAppearance;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Choose whether a school uses the light or the dark appearance.
 */
class SaveSchoolAppearance
{
    public function __construct(private RecordAuditEvent $auditor) {}

    public function save(School $school, SchoolAppearance $appearance, ?User $actor = null): School
    {
        return DB::transaction(function () use ($school, $appearance, $actor): School {
            $school->appearance = $appearance;
            $school->save();

            $this->auditor->record(
                AuditAction::SchoolAppearanceSaved,
                $school,
                ['appearance' => $appearance->value],
                $actor,
            );

            return $school->refresh();
        });
    }
}
