<?php

namespace App\Enums;

enum AdmissionEnquirySource: string
{
    case WalkIn = 'walk_in';
    case Phone = 'phone';
    case Website = 'website';
    case Referral = 'referral';
    case Whatsapp = 'whatsapp';
    case Autom8Lead = 'autom8_lead';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::WalkIn => 'Walk-in',
            self::Phone => 'Phone',
            self::Website => 'Website',
            self::Referral => 'Referral',
            self::Whatsapp => 'WhatsApp',
            self::Autom8Lead => 'WhatsApp bot lead',
            self::Other => 'Other',
        };
    }
}
