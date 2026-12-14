<?php

namespace App\Enums;

/**
 * Autom8 partner channel status mirrored from Meta / Autom8 (contract §6.8).
 */
enum WhatsappChannelStatus: string
{
    case Pending = 'pending';
    case Connected = 'connected';
    case PaymentMethodRequired = 'payment_method_required';
    case Degraded = 'degraded';
    case Disconnected = 'disconnected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Connected => 'Connected',
            self::PaymentMethodRequired => 'Payment method required',
            self::Degraded => 'Degraded',
            self::Disconnected => 'Disconnected',
        };
    }

    public function canSendUtilityMessages(): bool
    {
        return in_array($this, [self::Connected, self::Degraded], true);
    }
}
