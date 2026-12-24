<?php

namespace App\Enums;

/**
 * Autom8 connection state mirrored into Bodhini. Autom8 remains authoritative.
 */
enum WhatsappConnectionState: string
{
    case NotLinked = 'not_linked';
    case NotStarted = 'not_started';
    case SignupInProgress = 'signup_in_progress';
    case NumberVerificationPending = 'number_verification_pending';
    case DisplayNamePending = 'display_name_pending';
    case WaitingForRoutingSwitch = 'waiting_for_routing_switch';
    case Connected = 'connected';
    case Restricted = 'restricted';
    case QualityFlagged = 'quality_flagged';
    case Disconnected = 'disconnected';
    case ActionRequired = 'action_required';

    public function label(): string
    {
        return match ($this) {
            self::NotLinked => 'Not linked',
            self::NotStarted => 'Not started',
            self::SignupInProgress => 'Signup in progress',
            self::NumberVerificationPending => 'Number verification pending',
            self::DisplayNamePending => 'Display name pending',
            self::WaitingForRoutingSwitch => 'Waiting for routing switch',
            self::Connected => 'Connected',
            self::Restricted => 'Restricted',
            self::QualityFlagged => 'Quality flagged',
            self::Disconnected => 'Disconnected',
            self::ActionRequired => 'Action required',
        };
    }
}
