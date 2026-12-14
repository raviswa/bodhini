<?php

namespace App\Enums;

/**
 * The parts of the application a school can turn on or off.
 *
 * Identity, authorization, audit logging, and enrollment history are not
 * listed here on purpose: the application cannot work without them, so they
 * are never a setting.
 */
enum Feature: string
{
    /**
     * Daily and lesson registers.
     */
    case Attendance = 'attendance';

    /**
     * The student and guardian portal.
     */
    case Portal = 'portal';

    /**
     * Behaviour records and safeguarding cases.
     */
    case Discipline = 'discipline';

    /**
     * Health, counselling, and support records.
     */
    case Wellbeing = 'wellbeing';

    /**
     * Staff leave, qualifications, and cover.
     */
    case StaffOperations = 'staff_operations';

    /**
     * The school calendar and events.
     */
    case Events = 'events';

    /**
     * Bulk imports and outside integrations.
     */
    case Imports = 'imports';

    /**
     * Clubs and activities beyond classroom teaching.
     */
    case Programmes = 'programmes';

    public function label(): string
    {
        return match ($this) {
            self::Attendance => 'Attendance',
            self::Portal => 'Student and guardian portal',
            self::Discipline => 'Incidents and observations',
            self::Wellbeing => 'Student support and wellbeing',
            self::StaffOperations => 'Staff operations',
            self::Events => 'Calendar and events',
            self::Imports => 'Imports and integrations',
            self::Programmes => 'Programmes',
        };
    }

    /**
     * Get one sentence that says what the school turns off.
     */
    public function description(): string
    {
        return match ($this) {
            self::Attendance => 'Daily and lesson registers, and the attendance a family reads.',
            self::Portal => 'The area where learners and guardians sign in to read their own records.',
            self::Discipline => 'Incident and observation records, and safeguarding cases.',
            self::Wellbeing => 'Health notes, counselling, and support plans.',
            self::StaffOperations => 'Staff leave, qualifications, and cover for absent teachers.',
            self::Events => 'The school calendar and the events on it.',
            self::Imports => 'Bulk uploads and links to outside systems.',
            self::Programmes => 'Preschool, daycare, enrichment, and tuition programmes.',
        };
    }

    /**
     * Get the heading this feature belongs under on the settings screen.
     */
    public function group(): string
    {
        return match ($this) {
            self::Attendance, self::Events => 'Daily operations',
            self::Discipline, self::Wellbeing => 'Care and conduct',
            self::Portal => 'Families and learners',
            self::Programmes => 'Beyond the classroom',
            self::StaffOperations, self::Imports => 'Staff and data',
        };
    }

    /**
     * Get the features of each group, in the order the screen shows them.
     *
     * @return array<string, array<int, self>>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::cases() as $feature) {
            $groups[$feature->group()][] = $feature;
        }

        return $groups;
    }

    /**
     * Default every feature to on until the school turns it off.
     */
    public function defaultsToOn(): bool
    {
        return true;
    }

    /**
     * Get the values a form may send.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $feature): string => $feature->value, self::cases());
    }
}
