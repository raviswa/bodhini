<?php

namespace Tests\Unit;

use App\Enums\AdmissionEnquiryStatus;
use PHPUnit\Framework\TestCase;

class AdmissionEnquiryStatusTest extends TestCase
{
    public function test_the_superset_keeps_existing_bodhini_values_and_adds_the_new_stages(): void
    {
        $this->assertSame(
            [
                'enquiry',
                'contacted',
                'visit_scheduled',
                'visited',
                'application',
                'offered',
                'admitted',
                'enrolled',
                'waitlisted',
                'lost',
            ],
            array_map(
                static fn (AdmissionEnquiryStatus $status): string => $status->value,
                AdmissionEnquiryStatus::cases(),
            ),
        );
    }

    public function test_visit_scheduled_is_labelled_tour_booked(): void
    {
        $this->assertSame('Tour booked', AdmissionEnquiryStatus::VisitScheduled->label());
    }

    public function test_autom8_tour_booked_maps_onto_visit_scheduled(): void
    {
        $this->assertSame(AdmissionEnquiryStatus::VisitScheduled, AdmissionEnquiryStatus::fromAutom8Stage('Tour booked'));
        $this->assertSame(AdmissionEnquiryStatus::VisitScheduled, AdmissionEnquiryStatus::fromAutom8Stage('tour_booked'));
        $this->assertSame(AdmissionEnquiryStatus::Contacted, AdmissionEnquiryStatus::fromAutom8Stage('contacted'));
        $this->assertNull(AdmissionEnquiryStatus::fromAutom8Stage('unknown-stage'));
    }

    public function test_admitted_enrolled_and_lost_are_closed(): void
    {
        $this->assertTrue(AdmissionEnquiryStatus::Enquiry->isOpen());
        $this->assertTrue(AdmissionEnquiryStatus::Waitlisted->isOpen());
        $this->assertFalse(AdmissionEnquiryStatus::Admitted->isOpen());
        $this->assertFalse(AdmissionEnquiryStatus::Enrolled->isOpen());
        $this->assertFalse(AdmissionEnquiryStatus::Lost->isOpen());
    }
}
