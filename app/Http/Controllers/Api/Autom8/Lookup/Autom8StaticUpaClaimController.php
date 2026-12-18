<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Actions\Finance\CreateStaticUpaPaymentClaim;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class Autom8StaticUpaClaimController extends Controller
{
    public function __invoke(
        Request $request,
        string $childId,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
        RecordParentLookupAudit $audit,
        CreateStaticUpaPaymentClaim $claims,
        ParentApiPhone $phones,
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

        $validated = $request->validate([
            'utr' => ['required', 'string', 'min:8', 'max:64'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'screenshot' => ['nullable', 'file', 'image', 'max:5120'],
        ]);

        $guardian = null;

        if (filled($validated['guardian_phone'] ?? null)) {
            $guardian = User::query()
                ->whereIn('phone', $phones->variants($validated['guardian_phone']))
                ->first();
        }

        $screenshotPath = null;

        if ($request->hasFile('screenshot')) {
            $screenshotPath = $request->file('screenshot')->store(
                'static-upa-claims/'.$enrollment->school_id,
                'local',
            );
        }

        $amountPaise = isset($validated['amount'])
            ? (int) round(((float) $validated['amount']) * 100)
            : null;

        try {
            $claim = $claims->create(
                $enrollment,
                $validated['utr'],
                $amountPaise,
                $guardian,
                $screenshotPath,
            );
        } catch (InvalidValueException $exception) {
            if ($screenshotPath !== null) {
                Storage::disk('local')->delete($screenshotPath);
            }

            return response()->json([
                'error' => ['code' => 'claim_rejected', 'message' => $exception->getMessage()],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $audit->record($channel, $request, 'children.fees.static_upa_claim', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json([
            'claim_id' => $claim->public_id,
            'status' => $claim->status->value,
            'utr' => $claim->utr,
            'amount' => number_format($claim->amount_paise / 100, 2, '.', ''),
        ], Response::HTTP_CREATED);
    }
}
