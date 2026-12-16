<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Http\Controllers\Controller;
use App\Models\StudentFeeReceipt;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use App\Services\ParentApi\ParentDeepLinkIssuer;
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
        ParentDeepLinkIssuer $deepLinks,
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

        $guardianPhone = $verification->guardianPhoneForToken((string) $request->header('X-Autom8-Verification'))
            ?? (string) $request->query('phone', '');
        $guardian = $guardianPhone !== ''
            ? User::query()->where('phone', $guardianPhone)->first()
            : null;

        $receipts = StudentFeeReceipt::query()
            ->where('student_record_id', $enrollment->id)
            ->orderByDesc('issued_at')
            ->limit(20)
            ->get(['id', 'public_id', 'amount_paise', 'issued_at', 'school_id', 'student_record_id']);

        $audit->record($channel, $request, 'children.receipts', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json([
            'child_id' => $childId,
            'receipts' => $receipts->map(function (StudentFeeReceipt $receipt) use ($guardian, $deepLinks): array {
                $row = [
                    'receipt_id' => (string) $receipt->public_id,
                    'amount' => (string) round($receipt->amount_paise / 100, 2),
                    'issued_at' => $receipt->issued_at?->toIso8601String() ?? now()->toIso8601String(),
                ];

                if ($guardian !== null) {
                    $row['pdf_url'] = $deepLinks->receiptPdfUrl($guardian, $receipt);
                }

                return $row;
            })->all(),
        ]);
    }
}
