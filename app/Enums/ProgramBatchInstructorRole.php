<?php

namespace App\Enums;

enum ProgramBatchInstructorRole: string
{
    case Lead = 'lead';
    case Assisting = 'assisting';

    public function label(): string
    {
        return match ($this) {
            self::Lead => 'Lead',
            self::Assisting => 'Assisting',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role): string => $role->value, self::cases());
    }
}
