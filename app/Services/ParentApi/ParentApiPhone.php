<?php

namespace App\Services\ParentApi;

/**
 * Normalize guardian phone numbers for OTP lookup.
 */
class ParentApiPhone
{
    public function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '91') && strlen($digits) === 12) {
            return '+'.$digits;
        }

        if (strlen($digits) === 10) {
            return '+91'.$digits;
        }

        return '+'.$digits;
    }
}
