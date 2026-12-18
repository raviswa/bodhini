<?php

namespace App\Enums;

enum UpiQrCodeStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Closed = 'closed';
    case Paid = 'paid';
}
