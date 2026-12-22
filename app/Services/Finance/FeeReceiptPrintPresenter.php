<?php

namespace App\Services\Finance;

use App\Models\FeeReceiptPrintSetting;
use App\Models\OperatingEntity;
use App\Models\School;
use App\Models\StudentFeeReceipt;
use Illuminate\Support\Facades\Storage;

/**
 * Build print view data for a programme fee receipt.
 */
class FeeReceiptPrintPresenter
{
    public function __construct(private FeeReceiptPrintDefaults $defaults) {}

    /**
     * @return array<string, mixed>
     */
    public function forReceipt(StudentFeeReceipt $receipt, ?School $school = null): array
    {
        $receipt->loadMissing(['studentRecord.user', 'ledgerEntry']);

        $school ??= School::query()->with('organization')->find($receipt->school_id);

        if ($school === null) {
            throw new \InvalidArgumentException('Receipt campus could not be resolved.');
        }

        $settings = FeeReceiptPrintSetting::query()->where('school_id', $school->id)->first();
        $layout = array_merge($this->defaults->forSchool($school), $this->settingsArray($settings));

        $entity = null;
        if ($receipt->operating_entity_id !== null) {
            $entity = OperatingEntity::query()->find($receipt->operating_entity_id);
        }

        return [
            'receipt' => $receipt,
            'school' => $school,
            'learnerName' => $receipt->studentRecord?->user?->name ?? 'Learner',
            'layout' => $layout,
            'schoolLogoDataUri' => $layout['show_logo'] ? $this->fileDataUri($school->logo_path) : null,
            'campusAddress' => $layout['show_campus_address'] ? $this->formatAddress($school) : null,
            'gstin' => $layout['show_gst_breakdown'] ? ($entity?->gstin ?? $school->organization?->gstin) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function settingsArray(?FeeReceiptPrintSetting $settings): array
    {
        if ($settings === null) {
            return [];
        }

        $out = [];

        foreach ([
            'document_title',
            'header_subtitle',
            'footer_text',
            'accent_color',
            'signature_label',
        ] as $key) {
            if ($settings->{$key} !== null && $settings->{$key} !== '') {
                $out[$key] = $settings->{$key};
            }
        }

        foreach ([
            'show_logo',
            'show_campus_address',
            'show_payment_reference',
            'show_gst_breakdown',
        ] as $key) {
            $out[$key] = (bool) $settings->{$key};
        }

        return $out;
    }

    private function formatAddress(School $school): string
    {
        $parts = array_filter([
            $school->address,
            $school->city,
            $school->state,
            $school->postal_code,
        ], static fn (?string $part): bool => $part !== null && trim($part) !== '');

        return implode(', ', $parts);
    }

    private function fileDataUri(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (!Storage::disk('public')->exists($path)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($path);
        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}
