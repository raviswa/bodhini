<?php

namespace App\Enums;

enum AttendanceDayStatus: string
{
    case NotRecorded = 'not_recorded';
    case Present = 'present';
    case Absent = 'absent';
    case Late = 'late';
    case Partial = 'partial';
    case StillOnPremises = 'still_on_premises';

    public function label(): string
    {
        return match ($this) {
            self::NotRecorded => 'Not recorded',
            self::Present => 'Present',
            self::Absent => 'Absent',
            self::Late => 'Late',
            self::Partial => 'Partial',
            self::StillOnPremises => 'Still on premises',
        };
    }
}
