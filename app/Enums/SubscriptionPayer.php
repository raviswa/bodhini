<?php

namespace App\Enums;

/**
 * Who pays the Bodhini platform subscription for an operating entity.
 */
enum SubscriptionPayer: string
{
    case Brand = 'brand';

    case Entity = 'entity';

    public function label(): string
    {
        return match ($this) {
            self::Brand => 'Brand pays',
            self::Entity => 'Operating entity pays',
        };
    }
}
