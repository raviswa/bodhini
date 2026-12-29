<?php

namespace App\Enums;

/**
 * Where a request for a certificate or letter stands.
 */
enum OfficialDocumentRequestStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for the school',
            self::Sent => 'Sent by email',
            self::Declined => 'Declined',
            self::Cancelled => 'Taken back',
        };
    }
}
