<?php

namespace App\Enums;

/**
 * The kind of work an experience certificate describes.
 */
enum ExperienceCertificateRole: string
{
    case General = 'general';
    case MontessoriTeacher = 'montessori_teacher';
    case SupportStaff = 'support_staff';
    case Administration = 'administration';

    public function label(): string
    {
        return match ($this) {
            self::General => 'General',
            self::MontessoriTeacher => 'Montessori teacher / directress',
            self::SupportStaff => 'Support staff / caregiver / ayah',
            self::Administration => 'Admin / office staff',
        };
    }

    /**
     * What the person was responsible for, as the certificate words it.
     */
    public function responsibilities(): string
    {
        return match ($this) {
            self::General => 'guiding children through learning activities, managing classroom readiness, coordinating with parents, and supporting school events and administrative operations',
            self::MontessoriTeacher => 'planning and presenting Montessori materials across practical life, sensorial, language, and mathematics areas, maintaining student observation records, and fostering a warm, child-centered environment',
            self::SupportStaff => 'assisting with classroom hygiene, child safety, meal supervision, and daily care routines with warmth and attentiveness',
            self::Administration => 'parent inquiries, admissions coordination, fee tracking, attendance records, and day-to-day administrative operations',
        };
    }

    /**
     * Guess the kind of work from the job a person holds.
     */
    public static function forJobTitle(?string $jobTitle): self
    {
        $title = mb_strtolower((string) $jobTitle);

        $keywords = [
            self::SupportStaff->value => ['caretaker', 'caregiver', 'ayah', 'nanny', 'helper', 'support', 'attendant', 'housekeeping'],
            self::Administration->value => ['admin', 'office', 'coordinator', 'accountant', 'reception', 'clerk', 'manager', 'front desk'],
            self::MontessoriTeacher->value => ['teacher', 'directress', 'montessori', 'educator', 'tutor'],
        ];

        foreach ($keywords as $role => $words) {
            foreach ($words as $word) {
                if (str_contains($title, $word)) {
                    return self::from($role);
                }
            }
        }

        return self::General;
    }
}
