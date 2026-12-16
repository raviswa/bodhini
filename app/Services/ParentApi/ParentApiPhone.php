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

    /**
     * List the ways one number may be stored, so a lookup finds older rows.
     *
     * @return list<string>
     */
    public function variants(string $phone): array
    {
        $normalized = $this->normalize($phone);

        if ($normalized === '') {
            return [];
        }

        $digits = ltrim($normalized, '+');
        $variants = [$normalized, $digits];

        if (str_starts_with($digits, '91') && strlen($digits) === 12) {
            $variants[] = substr($digits, 2);
        }

        return array_values(array_unique($variants));
    }
}
