<?php

namespace App\Enums;

enum AttendanceDayMode: string
{
    case InOut = 'in_out';
    case PresentAbsent = 'present_absent';

    public function label(): string
    {
        return match ($this) {
            self::InOut => 'In / Out',
            self::PresentAbsent => 'Present / Absent',
        };
    }
}
