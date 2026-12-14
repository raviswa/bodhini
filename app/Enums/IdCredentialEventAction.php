<?php

namespace App\Enums;

/**
 * Append-only lifecycle actions for an ID credential.
 */
enum IdCredentialEventAction: string
{
    case Issued = 'issued';
    case Activated = 'activated';
    case Replaced = 'replaced';
    case Deactivated = 'deactivated';

    public function label(): string
    {
        return match ($this) {
            self::Issued => 'Issued',
            self::Activated => 'Activated',
            self::Replaced => 'Replaced',
            self::Deactivated => 'Deactivated',
        };
    }
}
