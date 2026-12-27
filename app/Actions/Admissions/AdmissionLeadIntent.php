<?php

namespace App\Actions\Admissions;

class AdmissionLeadIntent
{
    /**
     * @var list<string>
     */
    public const VALUES = [
        'enquiry',
        'admission',
        'tour',
        'visit',
        'application',
        'staff',
    ];

    public function qualifies(?string $intent): bool
    {
        $normalized = mb_strtolower(trim((string) $intent));

        if ($normalized === '') {
            return false;
        }

        if (in_array($normalized, self::VALUES, true)) {
            return true;
        }

        return str_contains($normalized, 'tour')
            || str_contains($normalized, 'visit')
            || str_contains($normalized, 'admission')
            || str_contains($normalized, 'enquir');
    }
}
