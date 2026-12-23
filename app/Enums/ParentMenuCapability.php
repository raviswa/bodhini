<?php

namespace App\Enums;

/**
 * WhatsApp “Hi” menu rows Autom8 may offer for a linked child.
 */
enum ParentMenuCapability: string
{
    case FeesAndReceipts = 'fees_and_receipts';
    case ReportAbsence = 'report_absence';
    case LeaveRequests = 'leave_requests';
    case InjuryNotes = 'injury_notes';
    case FamilyRequests = 'family_requests';
    case Faq = 'faq';
    case TalkToSchool = 'talk_to_school';
    case TourBooking = 'tour_booking';
    case Announcements = 'announcements';
    case EditChildDetails = 'edit_child_details';
    case UpdateHealth = 'update_health';
    case ManagePickups = 'manage_pickups';
    case ReferFriend = 'refer_friend';

    /**
     * Default menu for any enrolled child in a connected campus.
     *
     * @return list<string>
     */
    public static function defaultValues(): array
    {
        return array_map(
            static fn (self $capability): string => $capability->value,
            self::cases(),
        );
    }
}
