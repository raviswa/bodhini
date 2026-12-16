<?php

namespace App\Models;

use App\Enums\AttendanceDayMode;
use App\Enums\PickupVerificationMode;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Campus or programme attendance behaviour for scans and registers.
 *
 * @property PickupVerificationMode $pickup_verification
 */
class AttendanceSetting extends Model
{
    use InSchool;

    protected $fillable = [
        'organization_id',
        'school_id',
        'program_id',
        'mode',
        'absent_cutoff_time',
        'late_after_time',
        'allow_multiple_pairs',
        'debounce_seconds',
        'pickup_verification',
        'offline_max_skew_minutes',
        'require_in_out_for_hourly_fees',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => AttendanceDayMode::class,
            'pickup_verification' => PickupVerificationMode::class,
            'allow_multiple_pairs' => 'boolean',
            'debounce_seconds' => 'integer',
            'offline_max_skew_minutes' => 'integer',
            'require_in_out_for_hourly_fees' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function isCampusDefault(): bool
    {
        return $this->program_id === null;
    }
}
