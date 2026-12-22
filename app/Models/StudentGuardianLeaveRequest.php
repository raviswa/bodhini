<?php

namespace App\Models;

use App\Enums\StudentGuardianLeaveStatus;
use App\Traits\InSchool;
use Database\Factories\StudentGuardianLeaveRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property StudentGuardianLeaveStatus $status
 * @property Carbon $leave_date
 * @property Carbon $leave_until
 * @property Carbon|null $register_applied_through
 * @property string|null $note
 */
class StudentGuardianLeaveRequest extends Model
{
    /** @use HasFactory<StudentGuardianLeaveRequestFactory> */
    use HasFactory;

    use InSchool;

    protected $fillable = [
        'school_id',
        'student_record_id',
        'assigned_teacher_id',
        'guardian_phone',
        'leave_date',
        'leave_until',
        'note',
        'status',
        'register_applied_through',
        'external_event_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'leave_date' => 'date',
            'leave_until' => 'date',
            'register_applied_through' => 'date',
            'status' => StudentGuardianLeaveStatus::class,
        ];
    }

    /**
     * @return BelongsTo<StudentRecord, $this>
     */
    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_teacher_id');
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeCovering(Builder $query, string $from, string $to): Builder
    {
        return $query
            ->whereDate('leave_date', '<=', $to)
            ->whereDate('leave_until', '>=', $from);
    }

    public function covers(Carbon|string $day): bool
    {
        $on = Carbon::parse($day)->toDateString();

        return $this->leave_date->toDateString() <= $on
            && $this->leave_until->toDateString() >= $on;
    }

    public function rangeLabel(): string
    {
        if ($this->leave_date->equalTo($this->leave_until)) {
            return $this->leave_date->format('j M Y');
        }

        return $this->leave_date->format('j M Y').' – '.$this->leave_until->format('j M Y');
    }
}
