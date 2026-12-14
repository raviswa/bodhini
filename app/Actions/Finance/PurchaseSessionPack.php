<?php

namespace App\Actions\Finance;

use App\Enums\ProgramFeeKind;
use App\Enums\StudentFeeLedgerEntryType;
use App\Exceptions\InvalidValueException;
use App\Models\ProgramFeeTemplate;
use App\Models\ProgramParticipation;
use App\Models\ProgramParticipationSessionBalance;
use App\Models\StudentFeeLedgerEntry;
use App\Models\User;
use App\Services\Finance\ProgramFeeChargeAmountResolver;
use Illuminate\Support\Facades\DB;

class PurchaseSessionPack
{
    public function __construct(
        private PostStudentFeeLedgerEntry $postLedger,
        private ProgramFeeChargeAmountResolver $amounts,
    ) {}

    /**
     * @throws InvalidValueException
     */
    public function purchase(
        ProgramParticipation $participation,
        ProgramFeeTemplate $template,
        ?User $actor = null,
    ): StudentFeeLedgerEntry {
        if ($template->fee_kind !== ProgramFeeKind::SessionPack) {
            throw new InvalidValueException('This template is not a session pack.');
        }

        $sessions = (int) ($template->sessions_per_pack ?? 0);

        if ($sessions <= 0) {
            throw new InvalidValueException('This session pack template needs a session count.');
        }

        $open = ProgramParticipationSessionBalance::query()
            ->where('program_participation_id', $participation->id)
            ->where('program_fee_template_id', $template->id)
            ->where('sessions_remaining', '>', 0)
            ->exists();

        if ($open) {
            throw new InvalidValueException('This learner still has sessions left on an active pack.');
        }

        return DB::transaction(function () use ($participation, $template, $sessions, $actor): StudentFeeLedgerEntry {
            [$amount, $context] = $this->amounts->resolve($participation, $template);

            if ($amount <= 0) {
                throw new InvalidValueException('Nothing to charge for this pack after overrides.');
            }

            $enrollment = $participation->studentRecord;
            $actor ??= auth()->user();

            if ($enrollment === null) {
                throw new InvalidValueException('This programme place is not linked to a learner.');
            }

            $entry = $this->postLedger->post(
                enrollment: $enrollment,
                entryType: StudentFeeLedgerEntryType::Charge,
                amountPaise: $amount,
                description: sprintf('%s (%d sessions)', $template->name, $sessions),
                actor: $actor,
                effectiveOn: now(),
                participation: $participation,
                template: $template,
                context: array_merge($context, ['fee_kind' => ProgramFeeKind::SessionPack->value, 'sessions' => $sessions]),
                gstMeta: null,
            );

            ProgramParticipationSessionBalance::query()->create([
                'school_id' => $participation->school_id,
                'program_participation_id' => $participation->id,
                'program_fee_template_id' => $template->id,
                'sessions_remaining' => $sessions,
                'sessions_purchased' => $sessions,
                'purchased_at' => now(),
            ]);

            return $entry;
        });
    }
}
