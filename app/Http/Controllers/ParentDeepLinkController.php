<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Models\StudentFeeReceipt;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Finance\StudentFeeReceiptPdf;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ParentDeepLinkController extends Controller
{
    public function receiptPdf(
        Request $request,
        string $receipt,
        StudentFeeReceiptPdf $pdf,
        GuardianChildAccess $access,
        RecordAuditEvent $auditor,
    ): Response {
        abort_unless($request->hasValidSignature(), 403);

        $guardian = User::query()->findOrFail((int) $request->query('guardian'));
        $feeReceipt = StudentFeeReceipt::query()->where('public_id', $receipt)->firstOrFail();

        abort_unless($access->guardianCanViewEnrollment($guardian, $feeReceipt->studentRecord), 403);

        $auditor->record(
            action: AuditAction::ParentDeepLinkOpened,
            subject: $feeReceipt,
            context: [
                'kind' => 'receipt_pdf',
                'guardian_id' => $guardian->id,
            ],
            actor: $guardian,
            school: $feeReceipt->school_id,
        );

        return $pdf->downloadForSchool($feeReceipt);
    }

    public function childEditForm(
        Request $request,
        string $studentRecord,
        GuardianChildAccess $access,
        RecordAuditEvent $auditor,
    ): View {
        abort_unless($request->hasValidSignature(), 403);

        $guardian = User::query()->findOrFail((int) $request->query('guardian'));
        $enrollment = StudentRecord::query()->where('public_id', $studentRecord)->firstOrFail();

        abort_unless($access->guardianCanViewEnrollment($guardian, $enrollment), 403);

        $auditor->record(
            action: AuditAction::ParentDeepLinkOpened,
            subject: $enrollment,
            context: [
                'kind' => 'child_edit',
                'guardian_id' => $guardian->id,
            ],
            actor: $guardian,
            school: $enrollment->school_id,
        );

        $enrollment->load('user');

        return view('parent.child-edit-link', [
            'guardian' => $guardian,
            'enrollment' => $enrollment,
            'learner' => $enrollment->user,
            'signatureQuery' => $request->query(),
        ]);
    }
}
