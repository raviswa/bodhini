<?php

namespace App\Services\Autom8;

use App\Models\ParentLookupAuditLog;
use App\Models\TenantWhatsappChannel;
use Illuminate\Http\Request;

class RecordParentLookupAudit
{
    public function record(
        TenantWhatsappChannel $channel,
        Request $request,
        string $route,
        ?string $phoneE164 = null,
        ?string $childPublicId = null,
        ?string $verificationLevel = null,
    ): void {
        ParentLookupAuditLog::query()->create([
            'organization_id' => $channel->organization_id,
            'tenant_whatsapp_channel_id' => $channel->id,
            'correlation_id' => (string) $request->attributes->get('autom8_correlation_id', ''),
            'route' => $route,
            'phone_hash' => $phoneE164 !== null ? hash('sha256', $phoneE164) : null,
            'child_public_id' => $childPublicId,
            'verification_level' => $verificationLevel,
            'logged_at' => now(),
        ]);
    }
}
