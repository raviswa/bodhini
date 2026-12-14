<?php

namespace App\Models;

use App\Enums\StudentGuardianLeaveStatus;
use App\Traits\InSchool;
use Database\Factories\StudentGuardianLeaveRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentGuardianLeaveRequest extends Model
{
    /** @use HasFactory<StudentGuardianLeaveRequestFactory> */
    use HasFactory;

    use InSchool;

    protected $fillable = [
        'school_id',
        'student_record_id',
        'guardian_phone',
        'leave_date',
        'note',
        'status',
        'external_event_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'leave_date' => 'date',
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
}
