<?php

namespace App\Enums;

/**
 * The kinds of request gathered in one inbox.
 */
enum WorkInboxKind: string
{
    case Document = 'document';
    case GuardianLeave = 'guardian_leave';
    case StaffLeave = 'staff_leave';
    case FamilyRequest = 'family_request';
    case WhatsappHandoff = 'whatsapp_handoff';
    case AdmissionEnquiry = 'admission_enquiry';

    public function label(): string
    {
        return match ($this) {
            self::Document => 'Document requests',
            self::GuardianLeave => 'Guardian leave',
            self::StaffLeave => 'Staff leave',
            self::FamilyRequest => 'Family requests',
            self::WhatsappHandoff => 'WhatsApp handoffs',
            self::AdmissionEnquiry => 'New admission enquiries',
        };
    }

    /**
     * A sentence for email that names nobody.
     */
    public function announcement(): string
    {
        return match ($this) {
            self::Document => 'A new document request is waiting',
            self::GuardianLeave => 'A new absence request is waiting',
            self::StaffLeave => 'A new staff leave request is waiting',
            self::FamilyRequest => 'A new family request is waiting',
            self::WhatsappHandoff => 'Someone on WhatsApp asked to talk to a person',
            self::AdmissionEnquiry => 'A new admission enquiry is waiting',
        };
    }

    /**
     * The permissions of which a person needs one to handle this kind.
     *
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Document => ['update student', 'update teacher', 'update staff profile'],
            self::GuardianLeave => ['manage guardian leave'],
            self::StaffLeave => ['approve staff leave'],
            self::FamilyRequest => ['answer portal request'],
            self::WhatsappHandoff => ['manage whatsapp handoffs'],
            self::AdmissionEnquiry => ['manage admission enquiries'],
        };
    }

    /**
     * The permission needed to open the page where this kind is handled.
     */
    public function pagePermission(): ?string
    {
        return match ($this) {
            self::StaffLeave => 'read staff leave',
            self::FamilyRequest => 'read portal request',
            self::AdmissionEnquiry => 'read admission enquiries',
            default => null,
        };
    }
}
