<?php

namespace App\Enums;

enum ProgramBatchWaitlistStatus: string
{
    case Pending = 'pending';
    case Promoted = 'promoted';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting',
            self::Promoted => 'Promoted',
            self::Withdrawn => 'Withdrawn',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Pending;
    }
}
