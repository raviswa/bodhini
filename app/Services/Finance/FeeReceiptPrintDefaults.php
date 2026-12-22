<?php

namespace App\Services\Finance;

use App\Models\School;

/**
 * Baseline receipt print options before campus overrides.
 */
class FeeReceiptPrintDefaults
{
    /**
     * @return array{
     *     document_title: string,
     *     header_subtitle: ?string,
     *     footer_text: ?string,
     *     accent_color: string,
     *     show_logo: bool,
     *     show_campus_address: bool,
     *     show_payment_reference: bool,
     *     show_gst_breakdown: bool,
     *     signature_label: ?string,
     * }
     */
    public function forSchool(School $school): array
    {
        return [
            'document_title' => 'Fee receipt',
            'header_subtitle' => null,
            'footer_text' => 'This is a computer-generated receipt.',
            'accent_color' => '#0F766E',
            'show_logo' => true,
            'show_campus_address' => true,
            'show_payment_reference' => true,
            'show_gst_breakdown' => true,
            'signature_label' => 'Authorised signatory',
        ];
    }
}
