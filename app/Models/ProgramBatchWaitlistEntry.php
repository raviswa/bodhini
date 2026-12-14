<?php

namespace App\Models;

use App\Enums\ProgramBatchWaitlistStatus;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A learner waiting for a seat in a programme batch.
 *
 * @property ProgramBatchWaitlistStatus $status
 */
class ProgramBatchWaitlistEntry extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'program_batch_id',
        'student_record_id',
        'status',
        'position',
        'requested_at',
        'note',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ProgramBatchWaitlistStatus::Pending->value,
        'position' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProgramBatchWaitlistStatus::class,
            'position' => 'integer',
            'requested_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', ProgramBatchWaitlistStatus::Pending);
    }

    /**
     * @return BelongsTo<ProgramBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProgramBatch::class, 'program_batch_id');
    }

    /**
     * @return BelongsTo<StudentRecord, $this>
     */
    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }
}
