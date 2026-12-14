<?php

namespace App\Models;

use App\Enums\ProgramFeeKind;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A reusable fee rule attached to one programme.
 */
class ProgramFeeTemplate extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'program_id',
        'name',
        'fee_kind',
        'amount_paise',
        'sessions_per_pack',
        'term_bill_month',
        'hourly_rate_paise',
        'included_minutes_per_day',
        'grace_minutes',
        'gst_rate_bps',
        'hsn_sac',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fee_kind' => ProgramFeeKind::class,
            'amount_paise' => 'integer',
            'sessions_per_pack' => 'integer',
            'term_bill_month' => 'integer',
            'hourly_rate_paise' => 'integer',
            'included_minutes_per_day' => 'integer',
            'grace_minutes' => 'integer',
            'gst_rate_bps' => 'integer',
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
}
