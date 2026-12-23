<?php

namespace App\Actions\Finance;

use App\Actions\Autom8\QueueGuardianWhatsapp;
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
use App\Services\Finance\ProgramFeeChargeAmountResolver;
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
        private ProgramFeeChargeAmountResolver $chargeAmounts,
        private PurchaseSessionPack $purchaseSessionPack,
        private QueueGuardianWhatsapp $whatsapp,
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

            if ($template->fee_kind === ProgramFeeKind::SessionPack) {
                return $this->purchaseSessionPack->purchase($participation, $template, $actor);
            }

            [$amountPaise, $description, $context] = match ($template->fee_kind) {
                ProgramFeeKind::HourlyExtended => $this->hourlyCharge($template, $participation, $school->organization_id, $school->id, $forDay),
                default => $this->fixedCharge($template, $participation),
            };

            if ($amountPaise <= 0) {
                return null;
            }

            $entry = $this->postLedger->post(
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

            $feeKind = $template->getAttribute('fee_kind');
            $feeKind = $feeKind instanceof ProgramFeeKind ? $feeKind->value : (string) $feeKind;

            if ($feeKind === ProgramFeeKind::HourlyExtended->value && $entry->wasRecentlyCreated && $entry->amount_paise > 0) {
                $day = $forDay;

                DB::afterCommit(function () use ($entry, $enrollment, $day): void {
                    $this->whatsapp->queue(
                        $enrollment,
                        'extended_hours_charged',
                        [
                            'amount' => number_format($entry->amount_paise / 100, 2, '.', ''),
                            'date' => $day->format('j M Y'),
                        ],
                        'extended_hours_charged:'.$entry->id,
                    );
                });
            }

            return $entry;
        });
    }

    /**
     * @return array{0: int, 1: string, 2: array<string, mixed>}
     */
    private function fixedCharge(ProgramFeeTemplate $template, ProgramParticipation $participation): array
    {
        [$amountPaise, $context] = $this->chargeAmounts->resolve($participation, $template);

        return [
            $amountPaise,
            $template->name,
            array_merge(['fee_kind' => $template->fee_kind->value], $context),
        ];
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
