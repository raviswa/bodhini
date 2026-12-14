<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Http\Controllers\Controller;
use App\Models\StudentFeeReceipt;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class Autom8ChildReceiptsLookupController extends Controller
{
    public function __invoke(
        Request $request,
        string $childId,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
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

        $receipts = StudentFeeReceipt::query()
            ->where('student_record_id', $enrollment->id)
            ->orderByDesc('issued_at')
            ->limit(20)
            ->get(['public_id', 'amount_paise', 'issued_at']);

        $audit->record($channel, $request, 'children.receipts', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json([
            'child_id' => $childId,
            'receipts' => $receipts->map(fn (StudentFeeReceipt $receipt): array => [
                'receipt_id' => (string) $receipt->public_id,
                'amount' => (string) round($receipt->amount_paise / 100, 2),
                'issued_at' => $receipt->issued_at?->toIso8601String() ?? now()->toIso8601String(),
            ])->all(),
        ]);
    }
}
