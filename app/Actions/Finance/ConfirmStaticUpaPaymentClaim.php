<?php

namespace App\Actions\Finance;

use App\Enums\StaticUpaClaimStatus;
use App\Exceptions\InvalidValueException;
use App\Models\School;
use App\Models\StaticUpaPaymentClaim;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Staff confirms a static UPA claim without waiting for statement match.
 */
class ConfirmStaticUpaPaymentClaim
{
    public function __construct(
        private RecordStudentFeePayment $recordPayment,
        private CancelOpenFeePaymentOrders $cancelOpenOrders,
    ) {}

    /**
     * @throws InvalidValueException
     */
    public function confirm(StaticUpaPaymentClaim $claim, ?User $actor = null, ?string $note = null): StaticUpaPaymentClaim
    {
        return DB::transaction(function () use ($claim, $actor, $note): StaticUpaPaymentClaim {
            $claim = StaticUpaPaymentClaim::query()->lockForUpdate()->findOrFail($claim->id);

            if (!in_array($claim->status, [StaticUpaClaimStatus::Pending, StaticUpaClaimStatus::Matched], true)) {
                throw new InvalidValueException('This claim cannot be confirmed.');
            }

            if ($claim->confirmed_receipt_id !== null) {
                return $claim;
            }

            $school = School::query()->findOrFail($claim->school_id);
            school_context()->set($school, remember: false);

            $enrollment = $claim->studentRecord()->firstOrFail();

            $receipt = $this->recordPayment->record(
                enrollment: $enrollment,
                amountPaise: $claim->amount_paise,
                paymentMethod: 'static_upa',
                reference: $claim->utr,
                actor: $actor,
            );

            $this->cancelOpenOrders->cancelForEnrollment($enrollment);

            $claim->forceFill([
                'status' => StaticUpaClaimStatus::StaffConfirmed,
                'confirmed_receipt_id' => $receipt->id,
                'reviewed_by' => $actor?->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ])->save();

            return $claim->refresh();
        });
    }
}
