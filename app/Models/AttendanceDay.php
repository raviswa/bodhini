<?php

namespace App\Models;

use App\Enums\AttendanceDayMode;
use App\Enums\AttendanceDayStatus;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Derived daily attendance projection for one programme scope.
 *
 * @property AttendanceDayMode $mode_snapshot
 * @property AttendanceDayStatus $status
 * @property Carbon $attended_on
 */
class AttendanceDay extends Model
{
    use InSchool;

    /** @var list<string> */
    protected $fillable = [
        'organization_id',
        'school_id',
        'subject_type',
        'subject_id',
        'program_id',
        'programme_scope_key',
        'attended_on',
        'mode_snapshot',
        'status',
        'first_in_at',
        'last_out_at',
        'total_minutes',
        'open_check_in_at',
        'derived_from_event_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attended_on' => 'date',
            'mode_snapshot' => AttendanceDayMode::class,
            'status' => AttendanceDayStatus::class,
            'first_in_at' => 'datetime',
            'last_out_at' => 'datetime',
            'open_check_in_at' => 'datetime',
            'total_minutes' => 'integer',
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
     * @return BelongsTo<AttendanceEvent, $this>
     */
    public function derivedFromEvent(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'derived_from_event_id');
    }
}
