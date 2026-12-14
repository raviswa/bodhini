<?php

namespace App\Enums;

/**
 * How strictly checkout scans check authorised pickup people.
 */
enum PickupVerificationMode: string
{
    case Off = 'off';
    case Warn = 'warn';
    case Block = 'block';

    public function label(): string
    {
        return match ($this) {
            self::Off => 'Off',
            self::Warn => 'Warn staff',
            self::Block => 'Block checkout',
        };
    }
}
