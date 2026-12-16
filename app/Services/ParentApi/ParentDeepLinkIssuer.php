<?php

namespace App\Services\ParentApi;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Models\StudentFeeReceipt;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Short-lived signed URLs for WhatsApp deep links (receipt PDF, child edit form).
 */
class ParentDeepLinkIssuer
{
    public function __construct(private RecordAuditEvent $auditor) {}

    public function receiptPdfUrl(User $guardian, StudentFeeReceipt $receipt, int $ttlMinutes = 30): string
    {
        $url = URL::temporarySignedRoute(
            'parent.links.receipt-pdf',
            now()->addMinutes($ttlMinutes),
            [
                'receipt' => $receipt->public_id,
                'guardian' => $guardian->id,
            ],
        );

        $this->auditor->record(
            action: AuditAction::ParentDeepLinkIssued,
            subject: $receipt,
            context: [
                'kind' => 'receipt_pdf',
                'guardian_id' => $guardian->id,
                'receipt_public_id' => $receipt->public_id,
            ],
            actor: $guardian,
            school: $receipt->school_id,
        );

        return $url;
    }

    public function childEditUrl(User $guardian, StudentRecord $enrollment, int $ttlMinutes = 60): string
    {
        $url = URL::temporarySignedRoute(
            'parent.links.child-edit',
            now()->addMinutes($ttlMinutes),
            [
                'studentRecord' => $enrollment->public_id,
                'guardian' => $guardian->id,
            ],
        );

        $this->auditor->record(
            action: AuditAction::ParentDeepLinkIssued,
            subject: $enrollment,
            context: [
                'kind' => 'child_edit',
                'guardian_id' => $guardian->id,
                'child_public_id' => $enrollment->public_id,
            ],
            actor: $guardian,
            school: $enrollment->school_id,
        );

        return $url;
    }
}
