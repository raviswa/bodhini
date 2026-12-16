<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Actions\ParentApi\CreateParentFeePaymentIntent;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParentChildPaymentIntentController extends Controller
{
    public function __invoke(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        CreateParentFeePaymentIntent $createIntent,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $validated = $request->validate([
            'amount_paise' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        try {
            $intent = $createIntent->create(
                $request->user(),
                $studentRecord,
                isset($validated['amount_paise']) ? (int) $validated['amount_paise'] : null,
            );
        } catch (InvalidValueException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'data' => [
                'id' => $intent->public_id,
                'enrollment_id' => $studentRecord->id,
                'amount_paise' => $intent->amount_paise,
                'currency' => $intent->currency,
                'provider' => $intent->provider,
                'provider_order_id' => $intent->provider_order_id,
                'status' => $intent->status->value,
                'expires_at' => $intent->expires_at->toIso8601String(),
            ],
        ], Response::HTTP_CREATED);
    }
}
