<?php

namespace App\Actions\Finance;

use App\Enums\ProgramFeeDiscountRuleKind;
use App\Exceptions\InvalidValueException;
use App\Models\Program;
use App\Models\ProgramFeeDiscountRule;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveProgramFeeDiscountRule
{
    /**
     * @param  array{
     *     name: string,
     *     rule_kind: ProgramFeeDiscountRuleKind|string,
     *     value: int,
     *     program_fee_template_id?: int|null,
     *     is_active?: bool,
     * }  $attributes
     */
    public function create(Program $program, array $attributes, User $actor): ProgramFeeDiscountRule
    {
        return DB::transaction(function () use ($program, $attributes): ProgramFeeDiscountRule {
            if ($program->school_id !== current_school_id()) {
                throw new InvalidValueException('This programme is not on this campus.');
            }

            $kind = $attributes['rule_kind'] instanceof ProgramFeeDiscountRuleKind
                ? $attributes['rule_kind']
                : ProgramFeeDiscountRuleKind::from((string) $attributes['rule_kind']);

            if ((int) $attributes['value'] <= 0) {
                throw new InvalidValueException('Discount rules need a positive value.');
            }

            return ProgramFeeDiscountRule::query()->create([
                'school_id' => $program->school_id,
                'program_id' => $program->id,
                'program_fee_template_id' => $attributes['program_fee_template_id'] ?? null,
                'name' => trim($attributes['name']),
                'rule_kind' => $kind,
                'value' => (int) $attributes['value'],
                'is_active' => $attributes['is_active'] ?? true,
            ]);
        });
    }
}
