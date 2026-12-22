<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Models\FeeReceiptPrintSetting;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Create or update campus programme fee receipt print settings.
 */
class SaveFeeReceiptPrintSetting
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{
     *     document_title: string,
     *     header_subtitle?: ?string,
     *     footer_text?: ?string,
     *     accent_color?: ?string,
     *     show_logo?: bool,
     *     show_campus_address?: bool,
     *     show_payment_reference?: bool,
     *     show_gst_breakdown?: bool,
     *     signature_label?: ?string,
     * }  $data
     */
    public function save(School $school, array $data, ?User $actor = null): FeeReceiptPrintSetting
    {
        $actor ??= auth()->user();
        $accent = $data['accent_color'] ?? null;

        if ($accent !== null && $accent !== '' && !preg_match('/^#[0-9A-F]{6}$/i', (string) $accent)) {
            throw ValidationException::withMessages([
                'accent_color' => 'The accent colour must be a hex value like #0F766E.',
            ]);
        }

        return DB::transaction(function () use ($school, $data, $accent, $actor): FeeReceiptPrintSetting {
            $settings = FeeReceiptPrintSetting::query()->firstOrNew(['school_id' => $school->id]);

            $settings->fill([
                'organization_id' => $school->organization_id,
                'school_id' => $school->id,
                'document_title' => $data['document_title'],
                'header_subtitle' => $data['header_subtitle'] ?? null,
                'footer_text' => $data['footer_text'] ?? null,
                'accent_color' => $accent !== null && $accent !== '' ? strtoupper((string) $accent) : null,
                'show_logo' => (bool) ($data['show_logo'] ?? true),
                'show_campus_address' => (bool) ($data['show_campus_address'] ?? true),
                'show_payment_reference' => (bool) ($data['show_payment_reference'] ?? true),
                'show_gst_breakdown' => (bool) ($data['show_gst_breakdown'] ?? true),
                'signature_label' => $data['signature_label'] ?? null,
            ]);
            $settings->save();

            $this->recordAuditEvent->record(
                AuditAction::FeeReceiptPrintSettingSaved,
                $settings,
                ['document_title' => $settings->document_title],
                $actor,
                $school,
            );

            return $settings->refresh();
        });
    }
}
