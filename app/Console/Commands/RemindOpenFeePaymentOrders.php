<?php

namespace App\Console\Commands;

use App\Actions\Autom8\EnqueueAutom8PartnerEvent;
use App\Enums\FeePaymentOrderStatus;
use App\Exceptions\Autom8SendBlockedException;
use App\Models\FeePaymentOrder;
use App\Models\School;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\TenantWhatsappChannelResolver;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RemindOpenFeePaymentOrders extends Command
{
    protected $signature = 'fees:remind-open-upi-orders';

    protected $description = 'Send in-session WhatsApp nudges for open Razorpay UPI fee payment holds.';

    public function handle(
        TenantWhatsappChannelResolver $channels,
        EnqueueAutom8PartnerEvent $enqueue,
        ParentApiPhone $phones,
    ): int {
        FeePaymentOrder::query()
            ->with(['guardian', 'studentRecord.user', 'school'])
            ->where('upi_payment_status', FeePaymentOrderStatus::AwaitingPayment)
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '>', now())
            ->orderBy('id')
            ->each(function (FeePaymentOrder $order) use ($channels, $enqueue, $phones): void {
                $createdAt = $order->created_at ?? now();
                $holdExpires = $order->hold_expires_at;

                if ($order->reminded_at_10m === null && $createdAt->lte(now()->subMinutes(10))) {
                    if ($this->nudge($order, $channels, $enqueue, $phones, '10m')) {
                        $order->forceFill(['reminded_at_10m' => now()])->save();
                    }
                }

                $holdMinus15 = $holdExpires?->copy()->subMinutes(15);

                if (
                    $order->reminded_at_hold_minus_15m === null
                    && $holdMinus15 !== null
                    && $holdMinus15->lte(now())
                    && $holdExpires->isFuture()
                ) {
                    if ($this->nudge($order, $channels, $enqueue, $phones, 'hold15')) {
                        $order->forceFill(['reminded_at_hold_minus_15m' => now()])->save();
                    }
                }
            });

        return self::SUCCESS;
    }

    private function nudge(
        FeePaymentOrder $order,
        TenantWhatsappChannelResolver $channels,
        EnqueueAutom8PartnerEvent $enqueue,
        ParentApiPhone $phones,
        string $slot,
    ): bool {
        $school = $order->school ?? School::query()->with('organization')->find($order->school_id);
        $guardian = $order->guardian;

        if ($school?->organization === null || $guardian === null || blank($guardian->phone)) {
            return false;
        }

        $channel = $channels->forCampus($school->organization, $school);
        $recipient = $phones->normalize((string) $guardian->phone);

        if ($channel === null || $recipient === '') {
            return false;
        }

        try {
            $enqueue->enqueue(
                $channel,
                'fee_due_reminder',
                'en',
                $recipient,
                TenantWhatsappChannel::campusKeyForSchool($school),
                [
                    'guardian_name' => (string) $guardian->name,
                    'child_first_name' => (string) str($order->studentRecord?->user?->name ?? 'Child')->before(' '),
                    'campus_name' => (string) $school->name,
                    'amount' => number_format($order->amount_paise / 100, 2, '.', ''),
                    'due_date' => $order->hold_expires_at?->toDateString() ?? now()->toDateString(),
                ],
                strtoupper(substr(hash('sha256', 'fee_order_nudge:'.$order->id.':'.$slot), 0, 26)),
            );

            return true;
        } catch (Autom8SendBlockedException $exception) {
            Log::info('Open fee order nudge not sent.', [
                'fee_payment_order_id' => $order->id,
                'reason' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
