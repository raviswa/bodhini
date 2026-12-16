<?php

namespace App\Enums;

enum WhatsappHandoffStatus: string
{
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Waiting for staff',
            self::Closed => 'Answered',
        };
    }
}
