<?php

namespace Tests\Feature;

use App\Actions\Finance\RecordStudentFeePayment;
use App\Actions\Finance\SaveFeeReceiptPrintSetting;
use App\Enums\AuditAction;
use App\Models\StudentRecord;
use App\Services\Finance\FeeReceiptPrintPresenter;
use App\Services\Print\PrintService;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeeReceiptPrintTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_campus_can_save_fee_receipt_print_settings(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['manage programme fee template']);

        $settings = app(SaveFeeReceiptPrintSetting::class)->save($school, [
            'document_title' => 'Official fee acknowledgement',
            'header_subtitle' => 'Thank you for your payment',
            'footer_text' => 'Fees are non-refundable unless stated in policy.',
            'accent_color' => '#1D4ED8',
            'show_logo' => true,
            'signature_label' => 'For '.$school->name,
        ], auth()->user());

        $this->assertSame('Official fee acknowledgement', $settings->document_title);
        $this->assertSame('#1D4ED8', $settings->accent_color);
        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::FeeReceiptPrintSettingSaved->value,
        ]);
    }

    public function test_receipt_pdf_uses_custom_title_and_logo(): void
    {
        Storage::fake('public');

        $school = $this->workingSchool();
        $logoPath = 'logos/test-logo.png';
        Storage::disk('public')->put($logoPath, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));
        $school->update(['logo_path' => $logoPath]);

        app(SaveFeeReceiptPrintSetting::class)->save($school, [
            'document_title' => 'Campus fee voucher',
            'show_logo' => true,
        ], $this->memberOf($school));

        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $receipt = app(RecordStudentFeePayment::class)->record(
            $enrollment,
            25_000,
            'Cash',
            null,
            Carbon::parse('2026-08-15'),
            $this->memberOf($school),
        );

        $this->authorized_user(['read programme fee ledger']);

        $response = $this->get(route('student-fee-receipts.pdf', $receipt));
        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $html = PrintService::render(
            'print.student-fee-receipt',
            app(FeeReceiptPrintPresenter::class)->forReceipt($receipt, $school),
        );
        $this->assertStringContainsString('Campus fee voucher', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
    }
}
