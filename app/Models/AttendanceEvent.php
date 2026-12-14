<?php

namespace App\Models;

use App\Enums\AttendanceEventSource;
use App\Enums\AttendanceEventType;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Append-only attendance event (source of truth).
 *
 * @property AttendanceEventType $event_type
 * @property AttendanceEventSource $source
 * @property array<string, mixed>|null $meta
 * @property Carbon $recorded_at
 */
class AttendanceEvent extends Model
{
    use InSchool;

    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'organization_id',
        'school_id',
        'subject_type',
        'subject_id',
        'program_id',
        'program_participation_id',
        'programme_scope_key',
        'credential_id',
        'event_type',
        'source',
        'recorded_at',
        'received_at',
        'actor_id',
        'reason',
        'client_event_id',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_type' => AttendanceEventType::class,
            'source' => AttendanceEventSource::class,
            'recorded_at' => 'datetime',
            'received_at' => 'datetime',
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new RuntimeException('Attendance events are append-only.');
        });

        static::deleting(function (): never {
            throw new RuntimeException('Attendance events are append-only.');
        });
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
