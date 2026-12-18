<?php

namespace App\Actions\Finance;

use App\Actions\Autom8\EnqueueAutom8PartnerEvent;
use App\Exceptions\Autom8SendBlockedException;
use App\Models\Autom8OutboxEvent;
use App\Models\FeePaymentOrder;
use App\Models\School;
use App\Models\StudentFeeReceipt;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\TenantWhatsappChannelResolver;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Tell the guardian once that a programme fee receipt was issued.
 */
class QueueFeeReceiptIssued
{
    public function __construct(
        private TenantWhatsappChannelResolver $channels,
        private EnqueueAutom8PartnerEvent $enqueue,
        private ParentApiPhone $phones,
    ) {}

    public function queue(StudentFeeReceipt $receipt, ?FeePaymentOrder $order = null): ?Autom8OutboxEvent
    {
        $order ??= FeePaymentOrder::query()
            ->where('confirmed_receipt_id', $receipt->id)
            ->first();

        if ($order?->paid_notified_at !== null) {
            return null;
        }

        $enrollment = StudentRecord::query()->with('user')->find($receipt->student_record_id);
        $school = School::query()->with('organization')->find($receipt->school_id);

        if ($enrollment === null || $school?->organization === null) {
            return null;
        }

        $guardian = $this->resolveGuardian($order, $enrollment);

        if ($guardian === null) {
            return null;
        }

        $recipient = $this->phones->normalize((string) $guardian->phone);

        if ($recipient === '') {
            return null;
        }

        $channel = $this->channels->forCampus($school->organization, $school);

        if ($channel === null) {
            return null;
        }

        try {
            $outbox = $this->enqueue->enqueue(
                $channel,
                'fee_receipt_issued',
                'en',
                $recipient,
                TenantWhatsappChannel::campusKeyForSchool($school),
                [
                    'guardian_name' => (string) $guardian->name,
                    'child_first_name' => (string) str($enrollment->user?->name ?? 'Child')->before(' '),
                    'campus_name' => (string) $school->name,
                    'amount' => number_format($receipt->amount_paise / 100, 2, '.', ''),
                    'receipt_label' => (string) $receipt->receipt_number,
                ],
                $this->idempotencyKey($receipt),
            );
        } catch (Autom8SendBlockedException $exception) {
            Log::info('Fee receipt WhatsApp not sent.', [
                'student_fee_receipt_id' => $receipt->id,
                'reason' => $exception->getMessage(),
            ]);

            return null;
        }

        if ($order !== null) {
            $order->forceFill(['paid_notified_at' => now()])->save();
        }

        return $outbox;
    }

    private function resolveGuardian(?FeePaymentOrder $order, StudentRecord $enrollment): ?User
    {
        if ($order?->guardian_user_id !== null) {
            $guardian = User::query()->find($order->guardian_user_id);

            if ($guardian !== null && filled($guardian->phone)) {
                return $guardian;
            }
        }

        $learner = $enrollment->user;

        if ($learner === null) {
            return null;
        }

        $parentRecordIds = DB::table('parent_record_user')
            ->where('user_id', $learner->id)
            ->pluck('parent_record_id');

        return User::query()
            ->whereIn('id', DB::table('parent_records')->whereIn('id', $parentRecordIds)->pluck('user_id'))
            ->whereNotNull('phone')
            ->orderBy('id')
            ->first();
    }

    private function idempotencyKey(StudentFeeReceipt $receipt): string
    {
        return strtoupper(substr(hash('sha256', 'fee_receipt_issued:'.$receipt->id), 0, 26));
    }
}
