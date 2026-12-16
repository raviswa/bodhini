<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Actions\ParentApi\ConfirmParentFeePayment;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\ParentFeePaymentIntent;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stub confirmation for tests; production confirms from the provider webhook.
 */
class ParentPaymentConfirmController extends Controller
{
    public function __invoke(
        Request $request,
        ParentFeePaymentIntent $intent,
        GuardianChildAccess $access,
        ConfirmParentFeePayment $confirmPayment,
    ): JsonResponse {
        $guardian = $request->user();

        abort_unless(
            $intent->guardian_user_id === $guardian->id
                && $access->guardianCanViewEnrollment($guardian, $intent->studentRecord()->firstOrFail()),
            404,
        );

        try {
            $receipt = $confirmPayment->confirm($intent, $guardian);
        } catch (InvalidValueException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'data' => [
                'id' => $intent->public_id,
                'status' => $intent->status->value,
                'receipt' => [
                    'id' => $receipt->id,
                    'receipt_number' => $receipt->receipt_number,
                    'amount_paise' => $receipt->amount_paise,
                    'issued_at' => $receipt->issued_at->toIso8601String(),
                    'pdf_url' => route('api.v1.parent.receipts.pdf', $receipt),
                ],
            ],
        ]);
    }
}
