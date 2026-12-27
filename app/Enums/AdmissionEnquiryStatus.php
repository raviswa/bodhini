<?php

namespace App\Enums;

enum AdmissionEnquiryStatus: string
{
    case Enquiry = 'enquiry';
    case Contacted = 'contacted';
    case VisitScheduled = 'visit_scheduled';
    case Visited = 'visited';
    case Application = 'application';
    case Offered = 'offered';
    case Admitted = 'admitted';
    case Enrolled = 'enrolled';
    case Waitlisted = 'waitlisted';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Enquiry => 'Enquiry',
            self::Contacted => 'Contacted',
            self::VisitScheduled => 'Tour booked',
            self::Visited => 'Visited',
            self::Application => 'Application',
            self::Offered => 'Offered',
            self::Admitted => 'Admitted',
            self::Enrolled => 'Enrolled',
            self::Waitlisted => 'Waitlisted',
            self::Lost => 'Lost',
        };
    }

    public function isOpen(): bool
    {
        return !in_array($this, [self::Admitted, self::Enrolled, self::Lost], true);
    }

    public static function fromAutom8Stage(string $stage): ?self
    {
        $normalized = strtolower(trim($stage));

        return match ($normalized) {
            'tour booked', 'tour_booked' => self::VisitScheduled,
            default => self::tryFrom($normalized),
        };
    }
}
