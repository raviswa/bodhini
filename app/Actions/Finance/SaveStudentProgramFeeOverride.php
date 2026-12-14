<?php

namespace App\Actions\Finance;

use App\Exceptions\InvalidValueException;
use App\Models\ProgramParticipation;
use App\Models\StudentProgramFeeOverride;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveStudentProgramFeeOverride
{
    /**
     * @param  array{
     *     program_fee_template_id?: int|null,
     *     amount_paise?: int|null,
     *     percent_discount_bps?: int|null,
     *     waive?: bool,
     *     notes?: string|null,
     * }  $attributes
     */
    public function save(ProgramParticipation $participation, array $attributes, User $actor): StudentProgramFeeOverride
    {
        return DB::transaction(function () use ($participation, $attributes): StudentProgramFeeOverride {
            $waive = (bool) ($attributes['waive'] ?? false);
            $amount = isset($attributes['amount_paise']) ? (int) $attributes['amount_paise'] : null;
            $bps = isset($attributes['percent_discount_bps']) ? (int) $attributes['percent_discount_bps'] : null;
            $templateId = $attributes['program_fee_template_id'] ?? null;

            if (!$waive && $amount === null && $bps === null) {
                throw new InvalidValueException('Set a fixed amount, percent discount, or waive flag.');
            }

            $override = StudentProgramFeeOverride::query()->updateOrCreate(
                [
                    'program_participation_id' => $participation->id,
                    'program_fee_template_id' => $templateId,
                ],
                [
                    'school_id' => $participation->school_id,
                    'amount_paise' => $waive ? null : $amount,
                    'percent_discount_bps' => $waive ? null : $bps,
                    'waive' => $waive,
                    'notes' => isset($attributes['notes']) ? trim((string) $attributes['notes']) : null,
                ],
            );

            return $override;
        });
    }
}
