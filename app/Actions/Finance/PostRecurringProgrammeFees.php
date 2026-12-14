<?php

namespace App\Actions\Finance;

use App\Enums\ProgramFeeKind;
use App\Models\ProgramFeeTemplate;
use App\Models\ProgramParticipation;
use App\Models\School;
use App\Models\StudentFeeLedgerEntry;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Post one monthly recurring charge per active template and programme place.
 */
class PostRecurringProgrammeFees
{
    public function __construct(
        private ChargeProgramFee $chargeProgramFee,
    ) {}

    /**
     * @return list<StudentFeeLedgerEntry>
     */
    public function forSchool(School $school, CarbonInterface $forMonth, ?User $actor = null): array
    {
        $start = $forMonth->copy()->startOfMonth();
        $end = $forMonth->copy()->endOfMonth();

        $posted = [];

        $templates = ProgramFeeTemplate::query()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->where('fee_kind', ProgramFeeKind::RecurringMonthly)
            ->get();

        if ($templates->isEmpty()) {
            return [];
        }

        /** @var Collection<int, ProgramParticipation> $places */
        $places = ProgramParticipation::query()
            ->where('school_id', $school->id)
            ->running()
            ->whereIn('program_id', $templates->pluck('program_id')->unique())
            ->get();

        foreach ($places as $place) {
            foreach ($templates->where('program_id', $place->program_id) as $template) {
                if ($this->alreadyChargedThisMonth($place, $template, $start, $end)) {
                    continue;
                }

                $entry = $this->chargeProgramFee->charge($place, $template, $start, $actor);

                if ($entry !== null) {
                    $posted[] = $entry;
                }
            }
        }

        return $posted;
    }

    private function alreadyChargedThisMonth(
        ProgramParticipation $place,
        ProgramFeeTemplate $template,
        CarbonInterface $start,
        CarbonInterface $end,
    ): bool {
        return StudentFeeLedgerEntry::query()
            ->where('program_participation_id', $place->id)
            ->where('program_fee_template_id', $template->id)
            ->whereBetween('effective_on', [$start->toDateString(), $end->toDateString()])
            ->exists();
    }
}
