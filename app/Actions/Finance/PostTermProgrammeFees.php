<?php

namespace App\Actions\Finance;

use App\Enums\ProgramFeeKind;
use App\Models\ProgramFeeTemplate;
use App\Models\ProgramParticipation;
use App\Models\School;
use App\Models\StudentFeeLedgerEntry;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Post term templates whose bill month matches the run month.
 */
class PostTermProgrammeFees
{
    public function __construct(private ChargeProgramFee $chargeProgramFee) {}

    /**
     * @return list<StudentFeeLedgerEntry>
     */
    public function forSchool(School $school, CarbonInterface $forMonth, ?User $actor = null): array
    {
        $month = (int) $forMonth->month;
        $year = (int) $forMonth->year;
        $posted = [];

        $templates = ProgramFeeTemplate::query()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->where('fee_kind', ProgramFeeKind::Term)
            ->where('term_bill_month', $month)
            ->get();

        foreach ($templates as $template) {
            $places = ProgramParticipation::query()
                ->where('school_id', $school->id)
                ->where('program_id', $template->program_id)
                ->running()
                ->get();

            foreach ($places as $place) {
                if ($this->alreadyChargedThisYear($place, $template, $year)) {
                    continue;
                }

                $entry = $this->chargeProgramFee->charge($place, $template, $forMonth->copy()->startOfMonth(), $actor);

                if ($entry !== null) {
                    $posted[] = $entry;
                }
            }
        }

        return $posted;
    }

    private function alreadyChargedThisYear(
        ProgramParticipation $place,
        ProgramFeeTemplate $template,
        int $year,
    ): bool {
        return StudentFeeLedgerEntry::query()
            ->where('program_participation_id', $place->id)
            ->where('program_fee_template_id', $template->id)
            ->whereYear('effective_on', $year)
            ->exists();
    }
}
