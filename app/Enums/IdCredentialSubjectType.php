<?php

namespace App\Enums;

/**
 * Who an ID credential belongs to.
 */
enum IdCredentialSubjectType: string
{
    case StudentRecord = 'student_record';
    case StaffProfile = 'staff_profile';
    case AuthorisedPickup = 'authorised_pickup';

    public function label(): string
    {
        return match ($this) {
            self::StudentRecord => 'Child',
            self::StaffProfile => 'Staff',
            self::AuthorisedPickup => 'Authorised pickup',
        };
    }
}
