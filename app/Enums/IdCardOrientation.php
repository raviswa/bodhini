<?php

namespace App\Enums;

/**
 * Printed ID card orientation for packed designs.
 */
enum IdCardOrientation: string
{
    case Landscape = 'landscape';
    case Portrait = 'portrait';

    public function label(): string
    {
        return match ($this) {
            self::Landscape => 'Landscape',
            self::Portrait => 'Portrait',
        };
    }
}
