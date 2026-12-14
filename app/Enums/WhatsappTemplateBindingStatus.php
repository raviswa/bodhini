<?php

namespace App\Enums;

enum WhatsappTemplateBindingStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Paused = 'paused';
    case Rejected = 'rejected';
    case Disabled = 'disabled';

    public function canBindUtilitySend(): bool
    {
        return $this === self::Approved;
    }
}
