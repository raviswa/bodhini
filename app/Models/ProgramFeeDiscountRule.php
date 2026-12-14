<?php

namespace App\Models;

use App\Enums\ProgramFeeDiscountRuleKind;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramFeeDiscountRule extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'program_id',
        'program_fee_template_id',
        'name',
        'rule_kind',
        'value',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rule_kind' => ProgramFeeDiscountRuleKind::class,
            'value' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<ProgramFeeTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ProgramFeeTemplate::class, 'program_fee_template_id');
    }
}
