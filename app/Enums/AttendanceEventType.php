<?php

namespace App\Enums;

/**
 * Append-only attendance event kinds.
 */
enum AttendanceEventType: string
{
    case CheckIn = 'check_in';
    case CheckOut = 'check_out';
    case MarkPresent = 'mark_present';
    case MarkAbsent = 'mark_absent';
    case MarkLate = 'mark_late';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::CheckIn => 'Check in',
            self::CheckOut => 'Check out',
            self::MarkPresent => 'Present',
            self::MarkAbsent => 'Absent',
            self::MarkLate => 'Late',
            self::Void => 'Void',
        };
    }
}
