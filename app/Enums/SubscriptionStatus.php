<?php

namespace App\Enums;

/**
 * Whether a customer organization may use Bodhini.
 *
 * Trial and active organizations are open. Past due and suspended organizations
 * are closed to everyone except the platform administrator, who changes this by hand.
 */
enum SubscriptionStatus: string
{
    case Trial = 'trial';

    case Active = 'active';

    case PastDue = 'past_due';

    case Suspended = 'suspended';

    /**
     * Check whether people at this organization may use the application.
     */
    public function allowsAccess(): bool
    {
        return match ($this) {
            self::Trial, self::Active => true,
            self::PastDue, self::Suspended => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Trial',
            self::Active => 'Active',
            self::PastDue => 'Past due',
            self::Suspended => 'Suspended',
        };
    }

    /**
     * Explain the lock to someone who belongs to this organization.
     */
    public function lockMessage(): string
    {
        return match ($this) {
            self::Trial, self::Active => 'This organization can use Bodhini.',
            self::PastDue => 'This organization is past due. Access stays closed until the platform administrator marks it active.',
            self::Suspended => 'This organization is suspended. Access stays closed until the platform administrator restores it.',
        };
    }
}
