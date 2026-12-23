<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Actions\Finance\CreateFeePaymentOrder;
use App\Actions\Finance\IssueFeePaymentQr;
use App\Enums\FeePaymentOrderStatus;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\FeePaymentOrder;
use App\Models\SchoolPaymentSetting;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use App\Services\Finance\StudentFeeBalance;
use App\Services\ParentApi\ParentMenuLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class Autom8ChildFeesLookupController extends Controller
{
    public function __invoke(
        Request $request,
        string $childId,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
        StudentFeeBalance $balances,
        ParentMenuLookup $menu,
        RecordParentLookupAudit $audit,
        CreateFeePaymentOrder $createOrder,
        IssueFeePaymentQr $issueQr,
    ): JsonResponse {
        /** @var TenantWhatsappChannel $channel */
        $channel = $request->attributes->get('autom8_channel');
        $organization = $channel->organization()->firstOrFail();

        $enrollment = $children->resolve($organization, $channel, $childId);

        if ($enrollment === null) {
            return response()->json(['error' => ['code' => 'guardian_not_found']], Response::HTTP_NOT_FOUND);
        }

        try {
            $verification->assertVerified((string) $request->header('X-Autom8-Verification'), $enrollment);
        } catch (InvalidArgumentException) {
            return response()->json(['error' => ['code' => 'verification_required']], Response::HTTP_UNAUTHORIZED);
        }

        $owedPaise = $balances->owedPaise($enrollment);

        $audit->record($channel, $request, 'children.fees', childPublicId: $childId, verificationLevel: 'pin');

        $payload = [
            'child_id' => $childId,
            'currency' => 'INR',
            'balance' => (string) round($owedPaise / 100, 2),
            'as_of' => now()->toIso8601String(),
            'payment_methods' => [],
            'extended_hours_charges' => $menu->extendedHoursCharges($enrollment),
        ];

        if ($owedPaise <= 0) {
            return response()->json($payload);
        }

        $settings = SchoolPaymentSetting::query()->where('school_id', $enrollment->school_id)->first();

        if ($settings?->razorpayUpiQrReady()) {
            try {
                $order = FeePaymentOrder::query()
                    ->with('activeQr')
                    ->where('student_record_id', $enrollment->id)
                    ->whereIn('upi_payment_status', [
                        FeePaymentOrderStatus::Created,
                        FeePaymentOrderStatus::AwaitingPayment,
                        FeePaymentOrderStatus::PaymentPending,
                    ])
                    ->where(function ($query): void {
                        $query->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now());
                    })
                    ->latest('id')
                    ->first();

                if ($order === null) {
                    $order = $createOrder->create($enrollment, amountPaise: $owedPaise);
                }

                $qr = $order->activeQr;

                if ($qr === null || $qr->isExpiredAtClock() || $order->upi_payment_status === FeePaymentOrderStatus::Created) {
                    $qr = $issueQr->issue($order->fresh());
                    $order->refresh();
                }

                $payload['payment_methods'][] = 'razorpay_upi_qr';
                $payload['razorpay_upi_qr'] = [
                    'order_id' => $order->public_id,
                    'amount' => (string) round($order->amount_paise / 100, 2),
                    'qr_image_url' => $qr->image_url,
                    'qr_expires_at' => $qr->close_by->toIso8601String(),
                    'hold_expires_at' => $order->hold_expires_at?->toIso8601String(),
                ];
                $payload['pay_instructions'] = 'Scan the UPI QR to pay the fees due. Money goes to the school Razorpay account.';
            } catch (InvalidValueException $exception) {
                $payload['pay_instructions'] = $exception->getMessage();
            }
        }

        if ($settings?->staticUpaReady()) {
            $payload['payment_methods'][] = 'static_upa';
            $payload['static_upa'] = [
                'vpa' => $settings->static_upa_vpa,
                'payee_name' => $settings->static_upa_payee_name,
                'upi_uri' => $settings->staticUpaUri($owedPaise),
                'claim_path' => '/api/v1/autom8/children/'.$childId.'/fees/static-upa-claims',
            ];
        }

        if ($payload['payment_methods'] === []) {
            $payload['pay_instructions'] = 'Open the Bodhini parent app, choose Fees & receipts, and pay your balance online.';
            $payload['pwa_pay_path'] = '/v1/app#pay='.$childId;
        }

        return response()->json($payload);
    }
}
