<?php

namespace App\Services\Finance;

use App\Enums\ProgramFeeDiscountRuleKind;
use App\Models\ProgramFeeDiscountRule;
use App\Models\ProgramFeeTemplate;
use App\Models\ProgramParticipation;
use App\Models\StudentProgramFeeOverride;

/**
 * Resolve the charge amount for a template and programme place after overrides and rules.
 */
class ProgramFeeChargeAmountResolver
{
    /**
     * @return array{0: int, 1: array<string, mixed>}
     */
    public function resolve(ProgramParticipation $participation, ProgramFeeTemplate $template): array
    {
        $base = (int) $template->amount_paise;
        $context = ['base_paise' => $base];

        $override = StudentProgramFeeOverride::query()
            ->where('program_participation_id', $participation->id)
            ->where(function ($query) use ($template): void {
                $query->where('program_fee_template_id', $template->id)
                    ->orWhereNull('program_fee_template_id');
            })
            ->orderByRaw('CASE WHEN program_fee_template_id IS NULL THEN 1 ELSE 0 END')
            ->first();

        if ($override !== null) {
            if ($override->waive) {
                return [0, array_merge($context, ['waived' => true, 'override_id' => $override->id])];
            }

            if ($override->amount_paise !== null) {
                $base = (int) $override->amount_paise;
                $context['override_id'] = $override->id;
                $context['override_amount_paise'] = $base;
            } elseif ($override->percent_discount_bps !== null) {
                $discount = (int) round($base * (int) $override->percent_discount_bps / 10_000);
                $base = max(0, $base - $discount);
                $context['override_id'] = $override->id;
                $context['override_discount_bps'] = (int) $override->percent_discount_bps;
            }
        }

        $rules = ProgramFeeDiscountRule::query()
            ->where('program_id', $template->program_id)
            ->where('is_active', true)
            ->where(function ($query) use ($template): void {
                $query->whereNull('program_fee_template_id')
                    ->orWhere('program_fee_template_id', $template->id);
            })
            ->get();

        $appliedRuleIds = [];

        foreach ($rules as $rule) {
            $before = $base;
            $base = match ($rule->rule_kind) {
                ProgramFeeDiscountRuleKind::PercentBps => max(0, $base - (int) round($before * $rule->value / 10_000)),
                ProgramFeeDiscountRuleKind::FixedPaise => max(0, $base - (int) $rule->value),
            };

            if ($before !== $base) {
                $appliedRuleIds[] = $rule->id;
            }
        }

        if ($appliedRuleIds !== []) {
            $context['discount_rule_ids'] = $appliedRuleIds;
        }

        return [$base, $context];
    }
}
