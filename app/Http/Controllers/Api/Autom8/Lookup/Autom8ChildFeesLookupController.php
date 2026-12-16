<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Http\Controllers\Controller;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use App\Services\Finance\StudentFeeBalance;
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
        RecordParentLookupAudit $audit,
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
        ];

        if ($owedPaise > 0) {
            $payload['pay_instructions'] = 'Open the Bodhini parent app and choose Pay dues to pay this balance online.';
            $payload['pwa_pay_path'] = '/v1/app#pay='.$childId;
        }

        return response()->json($payload);
    }
}
