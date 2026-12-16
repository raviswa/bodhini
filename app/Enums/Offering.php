<?php

namespace App\Enums;

/**
 * What kinds of programme an organization or campus runs.
 *
 * {@see self::OtherTraining} is a label alias of enrichment for menus and
 * offerings profiles; programme rows still use {@see ProgramType::Enrichment}
 * until pilots need a separate type.
 */
enum Offering: string
{
    case Preschool = 'preschool';
    case Daycare = 'daycare';
    case Enrichment = 'enrichment';
    case Tuition = 'tuition';
    case OtherTraining = 'other_training';

    public function label(): string
    {
        return match ($this) {
            self::Preschool => 'Preschool',
            self::Daycare => 'Daycare',
            self::Enrichment => 'Enrichment',
            self::Tuition => 'Tuition',
            self::OtherTraining => 'Other training',
        };
    }

    /**
     * Offerings that map onto the same programme type for attendance and fees.
     */
    public function programType(): ProgramType
    {
        return match ($this) {
            self::Preschool => ProgramType::Preschool,
            self::Daycare => ProgramType::Daycare,
            self::Enrichment, self::OtherTraining => ProgramType::Enrichment,
            self::Tuition => ProgramType::Tuition,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $offering): string => $offering->value, self::cases());
    }
}
