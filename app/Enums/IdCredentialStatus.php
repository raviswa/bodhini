<?php

namespace App\Enums;

/**
 * Lifecycle state of an issued ID credential.
 */
enum IdCredentialStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Replaced = 'replaced';
    case Deactivated = 'deactivated';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Active => 'Active',
            self::Replaced => 'Replaced',
            self::Deactivated => 'Deactivated',
        };
    }

    public function isScannable(): bool
    {
        return $this === self::Active;
    }
}
