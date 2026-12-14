<?php

namespace App\Models;

use App\Enums\StudentFeePaymentScheduleStatus;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentFeePaymentSchedule extends Model
{
    use InSchool;

    protected $fillable = [
        'school_id',
        'student_record_id',
        'program_participation_id',
        'label',
        'due_on',
        'amount_paise',
        'status',
        'paid_ledger_entry_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'amount_paise' => 'integer',
            'status' => StudentFeePaymentScheduleStatus::class,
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
     * @return BelongsTo<ProgramParticipation, $this>
     */
    public function participation(): BelongsTo
    {
        return $this->belongsTo(ProgramParticipation::class, 'program_participation_id');
    }
}
