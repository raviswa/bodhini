<?php

namespace App\Enums;

enum OperatingEntityStatus: string
{
    case Active = 'active';

    case Suspended = 'suspended';

    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Suspended => 'Suspended',
            self::Terminated => 'Terminated',
        };
    }
}
