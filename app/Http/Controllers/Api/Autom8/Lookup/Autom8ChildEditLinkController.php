<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Http\Controllers\Controller;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8LookupChildResolver;
use App\Services\Autom8\Autom8LookupVerification;
use App\Services\Autom8\RecordParentLookupAudit;
use App\Services\ParentApi\ParentApiPhone;
use App\Services\ParentApi\ParentDeepLinkIssuer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class Autom8ChildEditLinkController extends Controller
{
    public function __invoke(
        Request $request,
        string $childId,
        Autom8LookupChildResolver $children,
        Autom8LookupVerification $verification,
        RecordParentLookupAudit $audit,
        ParentDeepLinkIssuer $deepLinks,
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

        $phone = $phones->normalize((string) $request->input('phone', $request->query('phone', '')));
        $guardian = User::query()->where('phone', $phone)->first();

        if ($guardian === null) {
            return response()->json(['error' => ['code' => 'guardian_not_found']], Response::HTTP_NOT_FOUND);
        }

        $url = $deepLinks->childEditUrl($guardian, $enrollment);

        $audit->record($channel, $request, 'children.edit_link', childPublicId: $childId, verificationLevel: 'pin');

        return response()->json([
            'child_id' => $childId,
            'edit_url' => $url,
            'expires_in' => 3600,
        ]);
    }
}
