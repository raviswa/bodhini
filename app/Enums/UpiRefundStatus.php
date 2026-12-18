<?php

namespace App\Enums;

enum UpiRefundStatus: string
{
    case Initiated = 'initiated';
    case Refunded = 'refunded';
    case Failed = 'failed';
}
