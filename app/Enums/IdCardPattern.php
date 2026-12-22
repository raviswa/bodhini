<?php

namespace App\Enums;

/**
 * Decorative pattern a campus can put on its ID cards.
 */
enum IdCardPattern: string
{
    case Corners = 'corners';
    case Stripe = 'stripe';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Corners => 'Corner triangles',
            self::Stripe => 'Bottom stripe',
            self::None => 'No pattern',
        };
    }
}
