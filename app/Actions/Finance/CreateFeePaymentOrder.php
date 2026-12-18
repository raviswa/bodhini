<?php

namespace App\Actions\Finance;

use App\Enums\FeePaymentOrderStatus;
use App\Exceptions\InvalidValueException;
use App\Models\FeePaymentOrder;
use App\Models\SchoolPaymentSetting;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Finance\StudentFeeBalance;
use Illuminate\Support\Facades\DB;

class CreateFeePaymentOrder
{
    public function __construct(private StudentFeeBalance $balances) {}

    /**
     * @throws InvalidValueException
     */
    public function create(
        StudentRecord $enrollment,
        ?User $guardian = null,
        ?int $amountPaise = null,
    ): FeePaymentOrder {
        $settings = SchoolPaymentSetting::query()
            ->where('school_id', $enrollment->school_id)
            ->first();

        if ($settings === null || !$settings->razorpayUpiQrReady()) {
            throw new InvalidValueException('This campus has not enabled Razorpay UPI QR payments.');
        }

        $owedPaise = $this->balances->owedPaise($enrollment);

        if ($owedPaise <= 0) {
            throw new InvalidValueException('There are no fees due for this child.');
        }

        $amountPaise ??= $owedPaise;

        if ($amountPaise <= 0) {
            throw new InvalidValueException('Payment must be more than zero paise.');
        }

        if ($amountPaise > $owedPaise) {
            throw new InvalidValueException('Payment cannot be more than the fees due.');
        }

        return DB::transaction(function () use ($enrollment, $guardian, $amountPaise): FeePaymentOrder {
            return FeePaymentOrder::query()->create([
                'school_id' => $enrollment->school_id,
                'student_record_id' => $enrollment->id,
                'guardian_user_id' => $guardian?->id,
                'amount_paise' => $amountPaise,
                'currency' => 'INR',
                'upi_payment_status' => FeePaymentOrderStatus::Created,
            ]);
        });
    }
}
