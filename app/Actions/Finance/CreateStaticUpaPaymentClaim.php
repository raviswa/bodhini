<?php

namespace App\Actions\Finance;

use App\Enums\StaticUpaClaimStatus;
use App\Exceptions\InvalidValueException;
use App\Models\SchoolPaymentSetting;
use App\Models\StaticUpaPaymentClaim;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Finance\StudentFeeBalance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreateStaticUpaPaymentClaim
{
    public function __construct(private StudentFeeBalance $balances) {}

    /**
     * @throws InvalidValueException
     */
    public function create(
        StudentRecord $enrollment,
        string $utr,
        ?int $amountPaise = null,
        ?User $guardian = null,
        ?string $screenshotPath = null,
    ): StaticUpaPaymentClaim {
        $settings = SchoolPaymentSetting::query()->where('school_id', $enrollment->school_id)->first();

        if ($settings === null || !$settings->static_upa_enabled || blank($settings->static_upa_vpa)) {
            throw new InvalidValueException('This campus has not enabled static UPI payments.');
        }

        $utr = strtoupper(trim($utr));

        if ($utr === '' || strlen($utr) < 8) {
            throw new InvalidValueException('Enter a valid UTR / UPI reference.');
        }

        $owedPaise = $this->balances->owedPaise($enrollment);

        if ($owedPaise <= 0) {
            throw new InvalidValueException('There are no fees due for this child.');
        }

        $amountPaise ??= $owedPaise;

        if ($amountPaise <= 0 || $amountPaise > $owedPaise) {
            throw new InvalidValueException('Claim amount must be within the fees due.');
        }

        if ($screenshotPath !== null && !Storage::disk('local')->exists($screenshotPath)) {
            throw new InvalidValueException('The payment screenshot could not be found.');
        }

        return DB::transaction(function () use ($enrollment, $utr, $amountPaise, $guardian, $screenshotPath): StaticUpaPaymentClaim {
            $existing = StaticUpaPaymentClaim::query()
                ->where('school_id', $enrollment->school_id)
                ->where('utr', $utr)
                ->first();

            if ($existing !== null) {
                throw new InvalidValueException('This UTR was already claimed at this campus.');
            }

            return StaticUpaPaymentClaim::query()->create([
                'school_id' => $enrollment->school_id,
                'student_record_id' => $enrollment->id,
                'guardian_user_id' => $guardian?->id,
                'amount_paise' => $amountPaise,
                'utr' => $utr,
                'screenshot_path' => $screenshotPath,
                'status' => StaticUpaClaimStatus::Pending,
            ]);
        });
    }
}
