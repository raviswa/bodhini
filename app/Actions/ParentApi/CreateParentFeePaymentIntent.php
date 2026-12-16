<?php

namespace App\Actions\ParentApi;

use App\Actions\Audit\RecordAuditEvent;
use App\Contracts\RazorpayPaymentGateway;
use App\Enums\AuditAction;
use App\Enums\ParentFeePaymentIntentStatus;
use App\Exceptions\InvalidValueException;
use App\Models\ParentFeePaymentIntent;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Finance\StudentFeeBalance;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Start an online payment of a child's outstanding fees for a guardian.
 */
class CreateParentFeePaymentIntent
{
    /**
     * Minutes an unpaid intent stays open.
     */
    public const EXPIRES_AFTER_MINUTES = 30;

    public function __construct(
        private GuardianChildAccess $access,
        private StudentFeeBalance $balances,
        private RazorpayPaymentGateway $gateway,
        private RecordAuditEvent $audit,
    ) {}

    /**
     * @throws InvalidValueException
     */
    public function create(User $guardian, StudentRecord $enrollment, ?int $amountPaise = null): ParentFeePaymentIntent
    {
        if (!$this->access->guardianCanViewEnrollment($guardian, $enrollment)) {
            throw new InvalidValueException('This guardian cannot pay for this child.');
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

        $publicId = (string) Str::ulid();

        $order = $this->gateway->createOrder([
            'amount_paise' => $amountPaise,
            'receipt' => $publicId,
            'notes' => [
                'student_record_id' => (string) $enrollment->id,
                'guardian_user_id' => (string) $guardian->id,
            ],
        ]);

        return DB::transaction(function () use ($guardian, $enrollment, $amountPaise, $publicId, $order): ParentFeePaymentIntent {
            $intent = ParentFeePaymentIntent::query()->create([
                'public_id' => $publicId,
                'school_id' => $enrollment->school_id,
                'student_record_id' => $enrollment->id,
                'guardian_user_id' => $guardian->id,
                'amount_paise' => $amountPaise,
                'currency' => 'INR',
                'provider' => $order['provider'],
                'provider_order_id' => $order['order_id'],
                'status' => ParentFeePaymentIntentStatus::Created,
                'expires_at' => now()->addMinutes(self::EXPIRES_AFTER_MINUTES),
            ]);

            $this->audit->record(
                action: AuditAction::ParentFeePaymentIntentCreated,
                subject: $intent,
                context: [
                    'amount_paise' => $amountPaise,
                    'student_record_id' => $enrollment->id,
                    'provider_order_id' => $intent->provider_order_id,
                ],
                actor: $guardian,
                school: $enrollment->school_id,
            );

            return $intent;
        });
    }
}
