<?php

namespace App\Actions\ParentApi;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Finance\RecordStudentFeePayment;
use App\Enums\AuditAction;
use App\Enums\ParentFeePaymentIntentStatus;
use App\Exceptions\InvalidValueException;
use App\Models\ParentFeePaymentIntent;
use App\Models\School;
use App\Models\StudentFeeReceipt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Turn a paid online intent into a campus receipt, once.
 */
class ConfirmParentFeePayment
{
    public function __construct(
        private RecordStudentFeePayment $recordPayment,
        private RecordAuditEvent $audit,
    ) {}

    /**
     * A repeated confirmation returns the receipt the first one issued.
     *
     * @throws InvalidValueException
     */
    public function confirm(ParentFeePaymentIntent $intent, User $actor): StudentFeeReceipt
    {
        return DB::transaction(function () use ($intent, $actor): StudentFeeReceipt {
            $locked = ParentFeePaymentIntent::query()->lockForUpdate()->findOrFail($intent->getKey());

            if ($locked->status === ParentFeePaymentIntentStatus::Confirmed && $locked->confirmed_receipt_id !== null) {
                return StudentFeeReceipt::query()->findOrFail($locked->confirmed_receipt_id);
            }

            $existing = StudentFeeReceipt::query()
                ->where('school_id', $locked->school_id)
                ->where('student_record_id', $locked->student_record_id)
                ->where('payment_method', 'razorpay')
                ->where('payment_reference', $locked->provider_order_id)
                ->first();

            if ($existing === null) {
                if ($locked->status !== ParentFeePaymentIntentStatus::Created) {
                    throw new InvalidValueException('This payment can no longer be confirmed.');
                }

                if ($locked->expires_at->isPast()) {
                    throw new InvalidValueException('This payment has expired.');
                }

                // The ledger is posted for the working school, and an API caller has none.
                school_context()->set(School::query()->findOrFail($locked->school_id), remember: false);

                $existing = $this->recordPayment->record(
                    enrollment: $locked->studentRecord()->firstOrFail(),
                    amountPaise: $locked->amount_paise,
                    paymentMethod: 'razorpay',
                    reference: $locked->provider_order_id,
                    actor: $actor,
                );
            }

            $locked->forceFill([
                'status' => ParentFeePaymentIntentStatus::Confirmed,
                'confirmed_receipt_id' => $existing->id,
            ])->save();

            $this->audit->record(
                action: AuditAction::ParentFeePaymentConfirmed,
                subject: $locked,
                context: [
                    'amount_paise' => $locked->amount_paise,
                    'receipt_id' => $existing->id,
                    'provider_order_id' => $locked->provider_order_id,
                ],
                actor: $actor,
                school: $locked->school_id,
            );

            $intent->setRawAttributes($locked->getAttributes(), true);

            return $existing;
        });
    }
}
