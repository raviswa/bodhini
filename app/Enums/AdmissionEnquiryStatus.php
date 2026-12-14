<?php

namespace App\Enums;

enum AdmissionEnquiryStatus: string
{
    case Enquiry = 'enquiry';
    case VisitScheduled = 'visit_scheduled';
    case Visited = 'visited';
    case Offered = 'offered';
    case Waitlisted = 'waitlisted';
    case Admitted = 'admitted';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Enquiry => 'Enquiry',
            self::VisitScheduled => 'Visit scheduled',
            self::Visited => 'Visited',
            self::Offered => 'Offered',
            self::Waitlisted => 'Waitlisted',
            self::Admitted => 'Admitted',
            self::Lost => 'Lost',
        };
    }

    public function isOpen(): bool
    {
        return !in_array($this, [self::Admitted, self::Lost], true);
    }
}
