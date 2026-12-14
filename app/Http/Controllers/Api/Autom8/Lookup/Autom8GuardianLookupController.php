<?php

namespace App\Http\Controllers\Api\Autom8\Lookup;

use App\Http\Controllers\Controller;
use App\Models\TenantWhatsappChannel;
use App\Services\Autom8\Autom8LookupGuardianQuery;
use App\Services\Autom8\RecordParentLookupAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Autom8GuardianLookupController extends Controller
{
    public function __invoke(
        Request $request,
        Autom8LookupGuardianQuery $query,
        RecordParentLookupAudit $audit,
    ): JsonResponse {
        /** @var TenantWhatsappChannel $channel */
        $channel = $request->attributes->get('autom8_channel');
        $organization = $channel->organization()->firstOrFail();
        $phone = (string) $request->query('phone', '');

        $result = $query->lookup($organization, $channel, $phone);

        if ($result === null) {
            return response()->json(['error' => ['code' => 'guardian_not_found']], Response::HTTP_NOT_FOUND);
        }

        $audit->record($channel, $request, 'guardians', $phone);

        return response()->json($result);
    }
}
