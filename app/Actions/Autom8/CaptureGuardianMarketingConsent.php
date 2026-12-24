<?php

namespace App\Actions\Autom8;

use App\Actions\Audit\RecordAuditEvent;
use App\Contracts\Autom8\Autom8PartnerClient;
use App\Enums\AuditAction;
use App\Models\GuardianMarketingConsent;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CaptureGuardianMarketingConsent
{
    public function __construct(
        private Autom8PartnerClient $partnerClient,
        private RecordGuardianMarketingConsent $recordConsent,
        private RecordAuditEvent $audit,
    ) {}

    public function capture(
        Organization $organization,
        string $phoneE164,
        string $source,
        string $formId,
        User $capturedBy,
    ): GuardianMarketingConsent {
        $existing = GuardianMarketingConsent::query()
            ->where('organization_id', $organization->id)
            ->where('phone_e164', $phoneE164)
            ->first();

        if ($existing !== null && $existing->opted_out_at !== null) {
            throw new InvalidArgumentException('This guardian opted out. Only the guardian can opt back in on WhatsApp.');
        }

        $body = json_encode([
            'phone_e164' => $phoneE164,
            'source' => $source,
            'form_id' => $formId,
            'captured_at' => now()->toIso8601String(),
            'captured_by' => (string) $capturedBy->id,
        ], JSON_THROW_ON_ERROR);

        $this->partnerClient->captureMarketingConsent(
            (string) $organization->public_id,
            $body,
            (string) Str::ulid(),
            (string) Str::ulid(),
        );

        $record = $this->recordConsent->recordStaffCapture(
            $organization,
            $phoneE164,
            $source,
            $formId,
            $capturedBy,
        );

        $this->audit->record(
            AuditAction::GuardianMarketingConsentCaptured,
            $record,
            [
                'form_id' => $formId,
                'source' => $source,
                'phone_e164' => $phoneE164,
            ],
            $capturedBy,
        );

        return $record;
    }
}
