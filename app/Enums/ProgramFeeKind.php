<?php

namespace App\Enums;

/**
 * How a programme fee template bills families.
 */
enum ProgramFeeKind: string
{
    case OneTime = 'one_time';
    case RecurringMonthly = 'recurring_monthly';
    case Term = 'term';
    case HourlyExtended = 'hourly_extended';
    case SessionPack = 'session_pack';

    public function label(): string
    {
        return match ($this) {
            self::OneTime => 'One-time',
            self::RecurringMonthly => 'Monthly recurring',
            self::Term => 'Per term',
            self::HourlyExtended => 'Extended hours (hourly)',
            self::SessionPack => 'Session pack',
        };
    }
}