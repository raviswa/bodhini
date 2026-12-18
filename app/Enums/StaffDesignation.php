<?php

namespace App\Enums;

/**
 * The job a person holds at a school.
 *
 * Teaching designations can be assigned to classes. A caretaker is staff and is not.
 */
enum StaffDesignation: string
{
    case LeadTeacher = 'lead_teacher';
    case Teacher = 'teacher';
    case AssistantTeacher = 'assistant_teacher';
    case Caretaker = 'caretaker';

    public function label(): string
    {
        return match ($this) {
            self::LeadTeacher => 'Lead teacher',
            self::Teacher => 'Teacher',
            self::AssistantTeacher => 'Assistant teacher',
            self::Caretaker => 'Caretaker',
        };
    }

    public function teaches(): bool
    {
        return $this !== self::Caretaker;
    }

    public static function fromJobTitle(?string $title): self
    {
        foreach (self::cases() as $case) {
            if ($case->label() === $title) {
                return $case;
            }
        }

        return self::Teacher;
    }
}
