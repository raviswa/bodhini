<?php

namespace App\Enums;

enum Autom8OutboxStatus: string
{
    case Pending = 'pending';
    case Delivering = 'delivering';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Skipped = 'skipped';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Delivered, self::Failed, self::Skipped], true);
    }
}
