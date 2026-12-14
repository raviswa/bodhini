<?php

namespace App\Enums;

/**
 * What kind of programme a school runs.
 *
 * Core covers the main day (preschool / daycare). Other cases are enrichment
 * and support programmes. Attendance screens group by isCoreAttendance().
 */
enum ProgramType: string
{
    case Core = 'core';
    case Club = 'club';
    case Intervention = 'intervention';
    case SupportService = 'support_service';
    case Extracurricular = 'extracurricular';
    case Special = 'special';

    public function label(): string
    {
        return match ($this) {
            self::Core => 'Core day / preschool',
            self::Club => 'Club',
            self::Intervention => 'Intervention',
            self::SupportService => 'Support service',
            self::Extracurricular => 'Extracurricular activity',
            self::Special => 'Special programme',
        };
    }

    /**
     * Core programmes appear under Preschool attendance; all others under Programmes attendance.
     */
    public function isCoreAttendance(): bool
    {
        return $this === self::Core;
    }

    /**
     * Get the values a form may send.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $type): string => $type->value, self::cases());
    }

    /**
     * @return list<self>
     */
    public static function coreAttendanceTypes(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type): bool => $type->isCoreAttendance()));
    }

    /**
     * @return list<self>
     */
    public static function enrichmentAttendanceTypes(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type): bool => !$type->isCoreAttendance()));
    }
}
