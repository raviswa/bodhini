<?php

namespace App\Enums;

/**
 * The certificates and letters a school issues for staff and learners.
 */
enum OfficialDocumentTemplate: string
{
    case ExperienceCertificate = 'experience-certificate';
    case AppointmentLetter = 'appointment-letter';
    case SalaryCertificate = 'salary-certificate';
    case InternshipCertificate = 'internship-certificate';
    case BonafideCertificate = 'bonafide-certificate';
    case FeeCertificate = 'fee-certificate';
    case TransferCertificate = 'transfer-certificate';
    case AdmissionConfirmation = 'admission-confirmation';
    case ProgressSummary = 'progress-summary';
    case NoDuesCertificate = 'no-dues-certificate';

    public function label(): string
    {
        return match ($this) {
            self::ExperienceCertificate => 'Experience Certificate',
            self::AppointmentLetter => 'Appointment / Offer Letter',
            self::SalaryCertificate => 'Salary Certificate',
            self::InternshipCertificate => 'Internship / Training Completion Certificate',
            self::BonafideCertificate => 'Bonafide Certificate',
            self::FeeCertificate => 'Fee Paid / Fee Structure Certificate',
            self::TransferCertificate => 'Transfer / Completion Certificate',
            self::AdmissionConfirmation => 'Admission Confirmation Letter',
            self::ProgressSummary => 'Attendance and Progress Summary',
            self::NoDuesCertificate => 'No Dues Certificate',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ExperienceCertificate => 'Confirms the role held and the dates worked.',
            self::AppointmentLetter => 'Sets out the designation, joining date, hours, salary, probation, leave, and notice period.',
            self::SalaryCertificate => 'States the current gross and net salary as proof of income.',
            self::InternshipCertificate => 'Confirms the observation or practice-teaching hours an intern completed.',
            self::BonafideCertificate => 'Confirms the child is currently enrolled.',
            self::FeeCertificate => 'Summarises the fees paid or charged over a year or term.',
            self::TransferCertificate => 'Issued when the child graduates or relocates, confirming conduct and fee clearance.',
            self::AdmissionConfirmation => 'Confirms the child’s seat for the coming academic year.',
            self::ProgressSummary => 'Summarises attendance and developmental milestones.',
            self::NoDuesCertificate => 'Confirms every fee has been cleared.',
        };
    }

    public function code(): string
    {
        return match ($this) {
            self::ExperienceCertificate => 'EC',
            self::AppointmentLetter => 'AL',
            self::SalaryCertificate => 'SC',
            self::InternshipCertificate => 'IC',
            self::BonafideCertificate => 'BC',
            self::FeeCertificate => 'FC',
            self::TransferCertificate => 'TC',
            self::AdmissionConfirmation => 'AC',
            self::ProgressSummary => 'PS',
            self::NoDuesCertificate => 'ND',
        };
    }

    public function isForStaff(): bool
    {
        return in_array($this, self::forStaff(), true);
    }

    /**
     * Check whether the document shows or certifies fees.
     */
    public function concernsFees(): bool
    {
        return in_array($this, [self::FeeCertificate, self::TransferCertificate, self::NoDuesCertificate], true);
    }

    /**
     * @return array<int, self>
     */
    public static function forStaff(): array
    {
        return [self::ExperienceCertificate, self::AppointmentLetter, self::SalaryCertificate, self::InternshipCertificate];
    }

    /**
     * @return array<int, self>
     */
    public static function forLearners(): array
    {
        return [self::BonafideCertificate, self::FeeCertificate, self::TransferCertificate, self::AdmissionConfirmation, self::ProgressSummary, self::NoDuesCertificate];
    }
}
