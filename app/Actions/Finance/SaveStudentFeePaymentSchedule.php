<?php

namespace App\Actions\Finance;

use App\Enums\StudentFeePaymentScheduleStatus;
use App\Exceptions\InvalidValueException;
use App\Models\StudentFeePaymentSchedule;
use App\Models\StudentRecord;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SaveStudentFeePaymentSchedule
{
    /**
     * @param  array{
     *     label: string,
     *     due_on: CarbonInterface|string,
     *     amount_paise: int,
     *     program_participation_id?: int|null,
     * }  $attributes
     */
    public function create(StudentRecord $enrollment, array $attributes, User $actor): StudentFeePaymentSchedule
    {
        return DB::transaction(function () use ($enrollment, $attributes): StudentFeePaymentSchedule {
            if ((int) $attributes['amount_paise'] <= 0) {
                throw new InvalidValueException('Installments must be more than zero paise.');
            }

            $due = $attributes['due_on'] instanceof CarbonInterface
                ? $attributes['due_on']
                : Carbon::parse((string) $attributes['due_on']);

            return StudentFeePaymentSchedule::query()->create([
                'school_id' => $enrollment->school_id,
                'student_record_id' => $enrollment->id,
                'program_participation_id' => $attributes['program_participation_id'] ?? null,
                'label' => trim($attributes['label']),
                'due_on' => $due->toDateString(),
                'amount_paise' => (int) $attributes['amount_paise'],
                'status' => StudentFeePaymentScheduleStatus::Pending,
            ]);
        });
    }
}
