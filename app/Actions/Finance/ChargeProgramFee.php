<?php

namespace App\Actions\Finance;

use App\Enums\ProgramFeeKind;
use App\Enums\StudentFeeLedgerEntryType;
use App\Exceptions\InvalidValueException;
use App\Models\ProgramFeeTemplate;
use App\Models\ProgramParticipation;
use App\Models\StudentFeeLedgerEntry;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Attendance\ProgramHoursStayedReader;
use App\Services\Finance\HourlyExtendedFeeCalculator;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Post a programme fee charge from a template (fixed or hourly extended).
 */
class ChargeProgramFee
{
    public function __construct(
        private PostStudentFeeLedgerEntry $postLedger,
        private HourlyExtendedFeeCalculator $hourlyCalculator,
        private ProgramHoursStayedReader $hoursStayedReader,
    ) {}

    /**
     * @throws InvalidValueException
     */
    public function charge(
        ProgramParticipation $participation,
        ProgramFeeTemplate $template,
        ?CarbonInterface $forDay = null,
        ?User $actor = null,
    ): ?StudentFeeLedgerEntry {
        if ($participation->program_id !== $template->program_id) {
            throw new InvalidValueException('This template does not belong to the learner\'s programme.');
        }

        return DB::transaction(function () use ($participation, $template, $forDay, $actor) {
            $enrollment = StudentRecord::query()->findOrFail($participation->student_record_id);
            $school = $enrollment->school;

            if ($school === null || $school->organization_id === null) {
                throw new InvalidValueException('This campus must belong to an organization before fees can be charged.');
            }

            $forDay ??= now();

            [$amountPaise, $description, $context] = match ($template->fee_kind) {
                ProgramFeeKind::HourlyExtended => $this->hourlyCharge($template, $participation, $school->organization_id, $school->id, $forDay),
                ProgramFeeKind::SessionPack => throw new InvalidValueException('Session pack billing is not available in this release yet.'),
                default => [
                    (int) $template->amount_paise,
                    $template->name,
                    ['fee_kind' => $template->fee_kind->value],
                ],
            };

            if ($amountPaise <= 0) {
                return null;
            }

            return $this->postLedger->post(
                enrollment: $enrollment,
                entryType: StudentFeeLedgerEntryType::Charge,
                amountPaise: $amountPaise,
                description: $description,
                actor: $actor,
                effectiveOn: $forDay,
                participation: $participation,
                template: $template,
                context: $context,
                gstMeta: $this->gstMeta($template, $amountPaise),
            );
        });
    }

    /**
     * @return array{0: int, 1: string, 2: array<string, mixed>}
     */
    private function hourlyCharge(
        ProgramFeeTemplate $template,
        ProgramParticipation $participation,
        int $organizationId,
        int $schoolId,
        CarbonInterface $day,
    ): array {
        $hours = $this->hoursStayedReader->forProgram(
            $organizationId,
            $schoolId,
            $participation->student_record_id,
            $participation->program_id,
            $day,
        );

        $minutes = $this->hourlyCalculator->billableMinutes($template, $hours);
        $amount = $this->hourlyCalculator->amountPaise($template, $hours);

        return [
            $amount,
            sprintf('%s — %d extended minutes on %s', $template->name, $minutes, $day->toDateString()),
            [
                'fee_kind' => $template->fee_kind->value,
                'minutes_billed' => $minutes,
                'hours_stayed' => $hours,
            ],
        ];
    }

    /**
     * @return array<string, int|string>|null
     */
    private function gstMeta(ProgramFeeTemplate $template, int $amountPaise): ?array
    {
        if ($template->gst_rate_bps === null) {
            return null;
        }

        $gst = (int) round($amountPaise * $template->gst_rate_bps / 10_000);

        return [
            'rate_bps' => $template->gst_rate_bps,
            'gst_paise' => $gst,
            'hsn_sac' => $template->hsn_sac,
        ];
    }
}
