<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProgramFeeOverride extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'program_participation_id',
        'program_fee_template_id',
        'amount_paise',
        'percent_discount_bps',
        'waive',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer',
            'percent_discount_bps' => 'integer',
            'waive' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ProgramParticipation, $this>
     */
    public function participation(): BelongsTo
    {
        return $this->belongsTo(ProgramParticipation::class, 'program_participation_id');
    }

    /**
     * @return BelongsTo<ProgramFeeTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ProgramFeeTemplate::class, 'program_fee_template_id');
    }
}
