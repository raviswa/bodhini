<?php

namespace App\Enums;

/**
 * What kind of programme a campus runs.
 *
 * Preschool and daycare are day programmes (In/Out attendance family).
 * Enrichment and tuition are the other programmes attendance family.
 */
enum ProgramType: string
{
    case Preschool = 'preschool';
    case Daycare = 'daycare';
    case Enrichment = 'enrichment';
    case Tuition = 'tuition';

    public function label(): string
    {
        return match ($this) {
            self::Preschool => 'Preschool',
            self::Daycare => 'Daycare',
            self::Enrichment => 'Enrichment',
            self::Tuition => 'Tuition',
        };
    }

    /**
     * Day programmes appear under Preschool attendance; others under Programmes attendance.
     */
    public function isDayProgrammeAttendance(): bool
    {
        return $this === self::Preschool || $this === self::Daycare;
    }

    /**
     * @deprecated Use isDayProgrammeAttendance()
     */
    public function isCoreAttendance(): bool
    {
        return $this->isDayProgrammeAttendance();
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
    public static function dayProgrammeAttendanceTypes(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type): bool => $type->isDayProgrammeAttendance()));
    }

    /**
     * @return list<self>
     *
     * @deprecated Use dayProgrammeAttendanceTypes()
     */
    public static function coreAttendanceTypes(): array
    {
        return self::dayProgrammeAttendanceTypes();
    }

    /**
     * @return list<self>
     */
    public static function enrichmentAttendanceTypes(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type): bool => !$type->isDayProgrammeAttendance()));
    }
}
