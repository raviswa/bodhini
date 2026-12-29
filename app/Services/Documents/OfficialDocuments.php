<?php

namespace App\Services\Documents;

use App\Enums\EmploymentType;
use App\Enums\EnrollmentStatus;
use App\Enums\OfficialDocumentTemplate as Template;
use App\Enums\Role;
use App\Enums\StudentFeeLedgerEntryType;
use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\FeeInvoice;
use App\Models\ParentRecord;
use App\Models\ProgramParticipation;
use App\Models\School;
use App\Models\StaffAvailability;
use App\Models\StaffProfile;
use App\Models\StudentFeeLedgerEntry;
use App\Models\StudentPayment;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Attendance\AttendanceSummary;
use App\Services\Finance\StudentFeeBalance;
use App\Services\Finance\StudentLedger;
use App\Services\Staff\ExperienceCertificate;
use Illuminate\Support\Facades\Gate;

/**
 * Decide which certificates and letters a person can be given, fill them in
 * from what the school holds, and write their wording.
 */
class OfficialDocuments
{
    private const string CONCERN = 'TO WHOMSOEVER IT MAY CONCERN';

    public function __construct(
        private OfficialDocumentRenderer $renderer,
        private ExperienceCertificate $staffDocuments,
        private StudentLedger $ledger,
        private StudentFeeBalance $programmeFees,
        private AttendanceSummary $attendance,
    ) {}

    public function mayIssueForStaff(User $actor, User $staff): bool
    {
        return $this->staffDocuments->mayIssue($actor, $staff);
    }

    /**
     * A child who has left may have lost their campus membership, yet still
     * need a transfer or completion certificate from this school.
     */
    public function mayIssueForLearner(User $actor, User $learner): bool
    {
        $enrollment = $learner->studentRecord()->first();

        if ($enrollment === null) {
            return false;
        }

        if ($learner->hasRole(Role::Student) && Gate::forUser($actor)->allows('update', [$learner, 'student'])) {
            return true;
        }

        return $enrollment->status->isClosed()
            && $actor->can('update student')
            && (!$learner->belongsToCurrentSchool() || !$learner->hasRole(Role::Student));
    }

    public function mayIssue(User $actor, User $person, Template $template): bool
    {
        if ($template->isForStaff()) {
            return $this->mayIssueForStaff($actor, $person);
        }

        if (!$this->mayIssueForLearner($actor, $person)) {
            return false;
        }

        if ($template->concernsFees()) {
            return $this->readsEveryFeeLedger($actor, $person);
        }

        if ($template === Template::ProgressSummary) {
            return $actor->can('read attendance');
        }

        return true;
    }

    /**
     * Say why a document cannot be issued for this person now.
     */
    public function refusal(User $person, Template $template): ?string
    {
        if ($template === Template::InternshipCertificate) {
            $profile = $this->staffDocuments->profileOf($person);

            return $profile?->employment_type === EmploymentType::Intern
                ? null
                : 'Only staff whose employment type is Intern can receive this certificate.';
        }

        if ($template->isForStaff()) {
            return null;
        }

        $enrollment = $this->enrollmentOf($person);

        if ($template === Template::BonafideCertificate && $enrollment->status !== EnrollmentStatus::Active) {
            return 'A bonafide certificate is only issued for a child who is currently enrolled.';
        }

        if (in_array($template, [Template::NoDuesCertificate, Template::TransferCertificate], true)) {
            $owed = $this->outstanding($enrollment);

            if ($owed > 0) {
                return 'Fees of '.money_text($owed).' are still outstanding. Clear them before issuing this certificate.';
            }
        }

        return null;
    }

    public function enrollmentOf(User $learner): StudentRecord
    {
        return $learner->studentRecord()->with(['academicCycleSection.academicLevel', 'academicCycleSection.academicYear'])->firstOrFail();
    }

    public function numberOf(User $person, Template $template): string
    {
        if ($template->isForStaff()) {
            return $this->staffDocuments->numberOf($person, $this->staffDocuments->profileOf($person));
        }

        $enrollment = $this->enrollmentOf($person);
        $number = trim((string) $enrollment->admission_number);

        return $number === '' ? str_pad((string) $enrollment->id, 3, '0', STR_PAD_LEFT) : $number;
    }

    /**
     * The people a document is normally sent to.
     *
     * @return array<int, array{name: string, email: string}>
     */
    public function recipients(User $person, Template $template): array
    {
        if ($template->isForStaff()) {
            return $this->usableEmail($person->email) ? [['name' => (string) $person->name, 'email' => (string) $person->email]] : [];
        }

        $recipients = [];

        foreach ($this->guardiansOf($person) as $guardian) {
            if ($this->usableEmail($guardian->email)) {
                $recipients[] = ['name' => (string) $guardian->name, 'email' => (string) $guardian->email];
            }
        }

        return $recipients;
    }

    /**
     * The fields one template asks for.
     *
     * @return array<int, array{key: string, label: string, type: string, required: bool, options: array<string, string>, hint: string}>
     */
    public function fields(Template $template, User $person): array
    {
        $title = $this->field('title', 'Title', 'select', false, ['' => 'None', ...array_combine(OfficialDocumentRenderer::TITLES, OfficialDocumentRenderer::TITLES)]);
        $designation = $this->field('designation', 'Designation');
        $purpose = $this->field('purpose', 'Purpose', 'text', false, hint: 'For example, a bank loan or a passport application.');
        $level = $this->field('level', 'Programme / level');
        $year = $this->field('year', 'Academic year');
        $guardian = $this->field('guardian', 'Parent / guardian', 'text', false);
        $from = $this->field('from', 'From date', 'date');
        $to = $this->field('to', 'To date', 'date');

        return match ($template) {
            Template::ExperienceCertificate => [],
            Template::AppointmentLetter => [
                $this->field('kind', 'Letter type', 'select', true, ['appointment' => 'Appointment letter', 'offer' => 'Offer letter']),
                $title,
                $designation,
                $this->field('employment', 'Employment type'),
                $this->field('joining', 'Joining date', 'date'),
                $this->field('hours', 'Working hours'),
                $this->field('gross', 'Monthly gross salary', 'money'),
                $this->field('salary', 'Salary structure', 'textarea', false, hint: 'For example, Basic 12,000; HRA 4,000; allowances 2,000.'),
                $this->field('probation', 'Probation period'),
                $this->field('leave', 'Leave policy', 'textarea'),
                $this->field('notice', 'Notice period'),
            ],
            Template::SalaryCertificate => [
                $title,
                $designation,
                $this->field('joining', 'Employed since', 'date'),
                $this->field('gross', 'Monthly gross salary', 'money'),
                $this->field('net', 'Monthly net salary', 'money'),
                $purpose,
            ],
            Template::InternshipCertificate => [
                $this->field('kind', 'Certificate type', 'select', true, ['internship' => 'Internship completion', 'training' => 'Training completion']),
                $title,
                $this->field('programme', 'Training programme'),
                $from,
                $to,
                $this->field('observation', 'Observation hours', 'number', false),
                $this->field('teaching', 'Practice-teaching hours', 'number', false),
                $this->field('activities', 'Activities', 'textarea'),
            ],
            Template::BonafideCertificate => [$guardian, $level, $year, $purpose],
            Template::FeeCertificate => [
                $this->field('kind', 'Certificate type', 'select', true, ['paid' => 'Fees paid', 'structure' => 'Fee structure']),
                $this->field('period', 'Period', 'select', true, $this->periodOptions($person)),
                $from,
                $to,
                $guardian,
                $level,
                $year,
            ],
            Template::TransferCertificate => [
                $this->field('kind', 'Certificate type', 'select', true, ['transfer' => 'Transfer certificate', 'completion' => 'Completion certificate']),
                $guardian,
                $level,
                $year,
                $this->field('leaving', 'Date of leaving', 'date'),
                $this->field('reason', 'Reason for leaving'),
                $this->field('next', 'Moving on to', 'text', false, hint: 'For example, LKG, UKG, or Grade 1.'),
                $this->field('conduct', 'Conduct'),
            ],
            Template::AdmissionConfirmation => [
                $guardian,
                $level,
                $year,
                $this->field('starts', 'Classes begin on', 'date'),
                $this->field('notes', 'Additional notes', 'textarea', false),
            ],
            Template::ProgressSummary => [
                $guardian,
                $level,
                $year,
                $from,
                $to,
                $this->field('addressee', 'Addressed to', 'text', false, hint: 'The receiving school, if known.'),
                $this->field('milestones', 'Developmental milestones', 'textarea'),
            ],
            Template::NoDuesCertificate => [
                $guardian,
                $level,
                $year,
                $this->field('asof', 'Cleared as of', 'date'),
                $this->field('covers', 'Fees covered'),
            ],
        };
    }

    /**
     * Fill a template in from what the school holds.
     *
     * @return array<string, string>
     */
    public function defaults(Template $template, User $person): array
    {
        $values = array_fill_keys(array_column($this->fields($template, $person), 'key'), '');
        $today = school_today()->toDateString();

        if ($template->isForStaff()) {
            $profile = $this->staffDocuments->profileOf($person);
            $known = [
                'title' => $this->renderer->titleFor($person),
                'designation' => $this->staffDocuments->designationOf($person, $profile),
                'employment' => ($profile?->employment_type ?? EmploymentType::FullTime)->label(),
                'joining' => (string) $profile?->joined_on?->toDateString(),
                'from' => (string) $profile?->joined_on?->toDateString(),
                'to' => (string) $profile?->employmentEndedOn()?->toDateString(),
                'hours' => $this->workingHours($profile),
                'probation' => '3 months',
                'leave' => 'Leave is granted as per the school’s leave policy.',
                'notice' => '1 month',
                'programme' => 'Montessori Teacher Training',
                'activities' => 'observing classroom practice, assisting with the preparation of the learning environment, and presenting Montessori activities under supervision',
                'kind' => $template === Template::InternshipCertificate ? 'internship' : 'appointment',
            ];

            return array_replace($values, array_intersect_key($known, $values));
        }

        $enrollment = $this->enrollmentOf($person);
        $section = $enrollment->academicCycleSection;
        $year = $section?->academicYear ?? current_academic_year();
        $guardian = $this->guardiansOf($person)[0] ?? null;
        $start = $year?->starts_on?->toDateString() ?? $enrollment->admission_date?->toDateString() ?? $today;
        $end = $year?->ends_on !== null && $year->ends_on->toDateString() < $today ? $year->ends_on->toDateString() : $today;

        $known = [
            'guardian' => (string) $guardian?->name,
            'level' => $this->levelOf($enrollment),
            'year' => (string) $year?->name,
            'from' => $start,
            'to' => max($start, $end),
            'asof' => $today,
            'covers' => 'tuition, transport, and material fees',
            'conduct' => 'Good',
            'milestones' => 'The child has shown steady progress in language, early numeracy, motor skills, and social interaction.',
        ];

        if ($template === Template::FeeCertificate) {
            $known['kind'] = 'paid';
            $known['period'] = $year === null ? 'custom' : 'year-'.$year->id;
            if ($year?->ends_on !== null) {
                $known['to'] = $year->ends_on->toDateString();
            }
        }

        if ($template === Template::TransferCertificate) {
            $graduated = $enrollment->status === EnrollmentStatus::Graduated;
            $change = $enrollment->status->isClosed()
                ? $enrollment->statusChanges()->reorder('effective_on', 'desc')->orderByDesc('id')->first()
                : null;
            $known['kind'] = $graduated ? 'completion' : 'transfer';
            $known['leaving'] = $change?->effective_on?->toDateString() ?? $today;
            $reason = trim((string) $change?->reason);
            $known['reason'] = $reason !== '' ? $reason : ($graduated ? 'Completion of the programme' : 'Relocation');
        }

        if ($template === Template::AdmissionConfirmation) {
            $upcoming = AcademicYear::query()->inSchool()->whereDate('starts_on', '>', $today)->orderBy('starts_on')->first() ?? $year;
            $known['year'] = (string) $upcoming?->name;
            $known['starts'] = (string) $upcoming?->starts_on?->toDateString();
        }

        return array_replace($values, array_intersect_key($known, $values));
    }

    /**
     * The days a chosen fee period covers.
     *
     * @return array{0: string, 1: string}|null
     */
    public function periodDates(string $period): ?array
    {
        [$kind, $id] = array_pad(explode('-', $period, 2), 2, '');

        $record = match ($kind) {
            'year' => AcademicYear::query()->inSchool()->find((int) $id),
            'term' => AcademicPeriod::query()->inSchool()->find((int) $id),
            default => null,
        };

        if ($record === null || $record->starts_on === null || $record->ends_on === null) {
            return null;
        }

        return [$record->starts_on->toDateString(), $record->ends_on->toDateString()];
    }

    /**
     * Write the document.
     *
     * @param  array<string, string>  $values
     * @param  array{reference: string, issued_on: string, signatory_name: string, signatory_designation: string}  $issue
     * @return array<string, mixed>
     */
    public function present(School $school, User $actor, User $person, Template $template, array $values, array $issue, bool $embedLogo = true): array
    {
        $letterhead = $this->renderer->letterhead($school, $embedLogo);
        $value = fn (string $key): string => trim((string) ($values[$key] ?? ''));
        $date = fn (string $key): string => $this->renderer->formatDate($value($key));
        $place = $letterhead['schoolPlace'];

        $document = [
            ...$letterhead,
            'reference' => trim($issue['reference']),
            'issuedOn' => $this->renderer->formatDate($issue['issued_on']),
            'addressee' => null,
            'salutation' => self::CONCERN,
            'heading' => mb_strtoupper($template->label()),
            'blocks' => [],
            'signatoryName' => trim($issue['signatory_name']),
            'signatoryDesignation' => trim($issue['signatory_designation']),
            'acceptance' => null,
        ];

        $named = trim($value('title').' '.$person->name);
        $purpose = $value('purpose') === '' ? '' : ' This certificate is issued on request for '.rtrim($value('purpose'), '.').'.';

        if ($template->isForStaff()) {
            $content = match ($template) {
                Template::AppointmentLetter => [
                    'addressee' => $named,
                    'salutation' => null,
                    'heading' => $value('kind') === 'offer' ? 'OFFER LETTER' : 'APPOINTMENT LETTER',
                    'blocks' => [
                        $this->paragraph('Dear '.$named.','),
                        $this->paragraph($value('kind') === 'offer'
                            ? 'We are pleased to offer you the position of '.$value('designation').' at '.$place.' on the following terms.'
                            : 'We are pleased to appoint you as '.$value('designation').' at '.$place.' on the following terms.'),
                        $this->details([
                            'Designation' => $value('designation'),
                            'Employment type' => $value('employment'),
                            'Joining date' => $date('joining'),
                            'Working hours' => $value('hours'),
                            'Monthly gross salary' => $this->renderer->money($value('gross')),
                            'Annual gross salary' => $this->renderer->money($value('gross'), 12),
                            'Salary structure' => $value('salary'),
                            'Probation period' => $value('probation'),
                            'Leave policy' => $value('leave'),
                            'Notice period' => $value('notice'),
                        ]),
                        $this->paragraph('During the probation period your performance will be reviewed, after which your appointment may be confirmed. Either party may end this employment by giving the notice stated above.'),
                        $this->paragraph('You are expected to follow the policies of the school and to uphold the safety and wellbeing of every child. Please sign and return a copy of this letter to confirm your acceptance.'),
                    ],
                    'acceptance' => 'I accept the terms stated above.',
                ],
                Template::SalaryCertificate => [
                    'blocks' => [
                        $this->paragraph('This is to certify that '.$named.' has been employed with '.$place.', as '.$value('designation').' since '.$date('joining').'. Their current salary is as follows.'),
                        $this->table(['', 'Monthly', 'Annual'], [
                            ['Gross salary', $this->renderer->money($value('gross')), $this->renderer->money($value('gross'), 12)],
                            ['Net salary', $this->renderer->money($value('net')), $this->renderer->money($value('net'), 12)],
                        ]),
                        $this->paragraph('The above details are as per the records of the school.'.$purpose),
                    ],
                ],
                Template::InternshipCertificate => [
                    'heading' => $value('kind') === 'training' ? 'TRAINING COMPLETION CERTIFICATE' : 'INTERNSHIP COMPLETION CERTIFICATE',
                    'blocks' => [
                        $this->paragraph('This is to certify that '.$named.' has successfully completed the '.$value('programme').' '.($value('kind') === 'training' ? 'training' : 'internship').' at '.$place.' from '.$date('from').' to '.$date('to').'.'),
                        $this->details([
                            'Observation hours' => $value('observation'),
                            'Practice-teaching hours' => $value('teaching'),
                        ]),
                        $this->paragraph('During this period, their work included '.rtrim($value('activities'), '.').'.'),
                        $this->paragraph('We found them to be sincere, eager to learn, and caring towards the children. We wish them every success in their teaching journey.'),
                    ],
                ],
                default => [],
            };

            return [...$document, ...$content];
        }

        $enrollment = $this->enrollmentOf($person);
        $child = (string) $person->name;
        $ward = $value('guardian') === '' ? $child : $child.', ward of '.$value('guardian');
        $birthday = $this->renderer->formatDate($person->birthday?->toDateString());
        $admitted = $this->renderer->formatDate($enrollment->admission_date?->toDateString());
        $admissionNumber = (string) $enrollment->admission_number;
        $level = $value('level');
        $year = $value('year');

        $content = match ($template) {
            Template::BonafideCertificate => [
                'blocks' => [
                    $this->paragraph('This is to certify that '.$ward.', is a bonafide student of '.$place.' and is currently enrolled in '.$level.' for the academic year '.$year.'.'),
                    $this->details([
                        'Name of the child' => $child,
                        'Date of birth' => $birthday,
                        'Admission number' => $admissionNumber,
                        'Date of admission' => $admitted,
                        'Programme / level' => $level,
                        'Academic year' => $year,
                    ]),
                    $this->paragraph('The above details are as per the records of the school.'.$purpose),
                ],
            ],
            Template::FeeCertificate => $this->feeContent($actor, $enrollment, $value('kind'), $ward, $place, $level, $year, $value('from'), $value('to')),
            Template::TransferCertificate => [
                'salutation' => null,
                'heading' => $value('kind') === 'completion' ? 'COMPLETION CERTIFICATE' : 'TRANSFER CERTIFICATE',
                'blocks' => [
                    $this->paragraph($value('kind') === 'completion'
                        ? 'This is to certify that '.$ward.', has successfully completed '.$level.' at '.$place.' in the academic year '.$year.'.'
                        : 'This is to certify that '.$ward.', was a student of '.$place.' in '.$level.' during the academic year '.$year.'.'),
                    $this->details([
                        'Name of the child' => $child,
                        'Date of birth' => $birthday,
                        'Admission number' => $admissionNumber,
                        'Date of admission' => $admitted,
                        'Programme / level' => $level,
                        'Academic year' => $year,
                        'Date of leaving' => $date('leaving'),
                        'Reason for leaving' => $value('reason'),
                        'Moving on to' => $value('next'),
                        'Conduct' => $value('conduct'),
                        'Fee status' => 'All fees cleared',
                    ]),
                    $this->paragraph('We wish the child all the very best for the years ahead.'),
                ],
            ],
            Template::AdmissionConfirmation => [
                'addressee' => $value('guardian') === '' ? 'The parent / guardian of '.$child : $value('guardian'),
                'salutation' => null,
                'blocks' => [
                    $this->paragraph('Dear '.($value('guardian') === '' ? 'Parent' : $value('guardian')).','),
                    $this->paragraph('We are pleased to confirm the admission of '.$child.' to '.$level.' at '.$place.' for the academic year '.$year.'. A seat has been reserved for your child.'),
                    $this->details([
                        'Name of the child' => $child,
                        'Date of birth' => $birthday,
                        'Admission number' => $admissionNumber,
                        'Programme / level' => $level,
                        'Academic year' => $year,
                        'Classes begin on' => $date('starts'),
                    ]),
                    ...($value('notes') === '' ? [] : [$this->paragraph($value('notes'))]),
                    $this->paragraph('We look forward to welcoming your child and your family to our school community.'),
                ],
            ],
            Template::ProgressSummary => $this->progressContent($enrollment, $ward, $place, $level, $year, $value('from'), $value('to'), $value('addressee'), $value('milestones')),
            Template::NoDuesCertificate => [
                'blocks' => [
                    $this->paragraph('This is to certify that '.$ward.', of '.$level.' at '.$place.' for the academic year '.$year.', has cleared all '.$value('covers').' as of '.$date('asof').'.'),
                    $this->details([
                        'Name of the child' => $child,
                        'Admission number' => $admissionNumber,
                        'Programme / level' => $level,
                        'Academic year' => $year,
                        'Outstanding balance' => money_text(0),
                    ]),
                    $this->paragraph('No dues are pending against the child in the records of the school.'),
                ],
            ],
            default => [],
        };

        return [...$document, ...$content];
    }

    /**
     * @return array<string, mixed>
     */
    private function feeContent(User $actor, StudentRecord $enrollment, string $kind, string $ward, string $place, string $level, string $year, string $from, string $to): array
    {
        $range = $this->renderer->formatDate($from).' to '.$this->renderer->formatDate($to);
        $valid = $this->renderer->isDate($from) && $this->renderer->isDate($to);
        $rows = [];

        if ($valid && $kind === 'structure') {
            if ($this->readsInvoices($actor)) {
                $invoices = FeeInvoice::query()->inSchool()
                    ->where('student_record_id', $enrollment->id)
                    ->whereDate('issue_date', '>=', $from)
                    ->whereDate('issue_date', '<=', $to)
                    ->with('feeInvoiceRecords')
                    ->orderBy('issue_date')
                    ->get();

                foreach ($invoices as $invoice) {
                    $amount = $invoice->amount->minus($invoice->waiver)->getAmount()->toFloat();
                    $rows[] = [$invoice->issue_date->toDateString(), (string) $invoice->name, $amount];
                }
            }

            if ($this->readsProgrammeFees($actor)) {
                $entries = StudentFeeLedgerEntry::query()->inSchool()
                    ->where('student_record_id', $enrollment->id)
                    ->whereIn('entry_type', [StudentFeeLedgerEntryType::Charge, StudentFeeLedgerEntryType::Discount, StudentFeeLedgerEntryType::Waiver])
                    ->whereDate('effective_on', '>=', $from)
                    ->whereDate('effective_on', '<=', $to)
                    ->orderBy('effective_on')
                    ->get();

                foreach ($entries as $entry) {
                    $rows[] = [$entry->effective_on->toDateString(), (string) ($entry->description ?: $entry->entry_type->label()), $entry->signedAmountPaise() / 100];
                }
            }
        } elseif ($valid) {
            if ($this->readsInvoices($actor)) {
                $payments = StudentPayment::query()->inSchool()
                    ->where('student_record_id', $enrollment->id)
                    ->stillStanding()
                    ->whereDate('received_on', '>=', $from)
                    ->whereDate('received_on', '<=', $to)
                    ->orderBy('received_on')
                    ->get();

                foreach ($payments as $payment) {
                    $rows[] = [$payment->received_on->toDateString(), 'Payment #'.$payment->id.' ('.$payment->methodLabel().')', $payment->amount->getAmount()->toFloat()];
                }
            }

            if ($this->readsProgrammeFees($actor)) {
                $entries = StudentFeeLedgerEntry::query()->inSchool()
                    ->where('student_record_id', $enrollment->id)
                    ->where('entry_type', StudentFeeLedgerEntryType::Payment)
                    ->whereNull('reversal_of_id')
                    ->whereDoesntHave('reversals')
                    ->whereDate('effective_on', '>=', $from)
                    ->whereDate('effective_on', '<=', $to)
                    ->with('receipt')
                    ->orderBy('effective_on')
                    ->get();

                foreach ($entries as $entry) {
                    $rows[] = [$entry->effective_on->toDateString(), (string) ($entry->receipt?->receipt_number ?? 'Fee payment'), $entry->amount_paise / 100];
                }
            }
        }

        usort($rows, fn (array $left, array $right): int => strcmp($left[0], $right[0]));
        $total = round(array_sum(array_column($rows, 2)), 2);

        $table = $this->table(
            ['Date', $kind === 'structure' ? 'Fee' : 'Receipt', 'Amount'],
            array_map(fn (array $row): array => [$this->renderer->formatDate($row[0]), $row[1], money_text((float) $row[2])], $rows),
            ['', 'Total', money_text($total)],
        );

        return [
            'heading' => $kind === 'structure' ? 'FEE STRUCTURE CERTIFICATE' : 'FEE PAID CERTIFICATE',
            'blocks' => [
                $this->paragraph($kind === 'structure'
                    ? 'This is to certify that the fees charged for '.$ward.', enrolled in '.$level.' at '.$place.' for the academic year '.$year.', for the period '.$range.' are as follows.'
                    : 'This is to certify that '.$place.' has received fees amounting to '.money_text($total).' towards '.$ward.', enrolled in '.$level.' for the academic year '.$year.', during the period '.$range.'.'),
                $rows === [] ? $this->paragraph('No fees were recorded for this period.') : $table,
                $this->paragraph('This certificate is issued on the request of the parent / guardian.'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function progressContent(StudentRecord $enrollment, string $ward, string $place, string $level, string $year, string $from, string $to, string $addressee, string $milestones): array
    {
        $summary = $this->renderer->isDate($from) && $this->renderer->isDate($to)
            ? $this->attendance->forStudent($enrollment, $from, $to)
            : null;

        $attendance = $summary === null || $summary['rate'] === null
            ? 'No attendance was recorded for this period.'
            : 'Between '.$this->renderer->formatDate($from).' and '.$this->renderer->formatDate($to).', the child attended '.$summary['present'].' of '.$summary['recorded'].' recorded '.($summary['kind'] === 'daily' ? 'days' : 'sessions').', an attendance of '.rtrim(rtrim(number_format($summary['rate'], 1), '0'), '.').'%.';

        return [
            'addressee' => $addressee === '' ? null : $addressee,
            'salutation' => $addressee === '' ? self::CONCERN : null,
            'blocks' => [
                $this->paragraph('This letter summarises the attendance and progress of '.$ward.', enrolled in '.$level.' at '.$place.' for the academic year '.$year.'.'),
                $this->paragraph($attendance),
                $this->paragraph('Developmental milestones: '.$milestones),
                $this->paragraph('We hope this summary is helpful and will be glad to provide any further information.'),
            ],
        ];
    }

    private function outstanding(StudentRecord $enrollment): float
    {
        $owed = $this->ledger->balance($enrollment, $enrollment->school_id) + $this->programmeFees->owedPaise($enrollment) / 100;

        return round(max(0.0, $owed), 2);
    }

    /**
     * A fee document must not leave out a ledger the issuer cannot read.
     */
    private function readsEveryFeeLedger(User $actor, User $learner): bool
    {
        $invoices = $this->readsInvoices($actor);
        $programme = $this->readsProgrammeFees($actor);

        if (!$invoices && !$programme) {
            return false;
        }

        $enrollmentId = $learner->studentRecord()->value('id');

        if (!$invoices && (FeeInvoice::query()->inSchool()->where('student_record_id', $enrollmentId)->exists()
            || StudentPayment::query()->inSchool()->where('student_record_id', $enrollmentId)->exists())) {
            return false;
        }

        return $programme || !StudentFeeLedgerEntry::query()->inSchool()->where('student_record_id', $enrollmentId)->exists();
    }

    private function readsInvoices(User $actor): bool
    {
        return Gate::forUser($actor)->allows('viewAny', FeeInvoice::class);
    }

    private function readsProgrammeFees(User $actor): bool
    {
        return Gate::forUser($actor)->allows('viewAny', StudentFeeLedgerEntry::class);
    }

    /**
     * @return array<int, User>
     */
    private function guardiansOf(User $learner): array
    {
        return $learner->parents()
            ->with('user')
            ->orderByPivot('is_fee_payer', 'desc')
            ->orderBy('parent_records.id')
            ->get()
            ->map(fn (ParentRecord $record): ?User => $record->user)
            ->filter()
            ->values()
            ->all();
    }

    public function usableEmail(?string $email): bool
    {
        return filled($email) && !str_ends_with(mb_strtolower((string) $email), '.invalid');
    }

    private function levelOf(StudentRecord $enrollment): string
    {
        $level = trim((string) $enrollment->academicCycleSection?->academicLevel?->name);

        if ($level !== '') {
            return $level;
        }

        $participation = ProgramParticipation::query()->inSchool()
            ->where('student_record_id', $enrollment->id)
            ->running()
            ->orderByDesc('is_primary')
            ->with('program')
            ->first();

        return (string) ($participation?->program?->name ?? $enrollment->academicCycleSection?->displayName());
    }

    /**
     * @return array<string, string>
     */
    private function periodOptions(User $learner): array
    {
        $options = [];
        $year = $this->enrollmentOf($learner)->academicCycleSection?->academicYear ?? current_academic_year();

        if ($year !== null) {
            $options['year-'.$year->id] = 'Academic year '.$year->name;

            foreach ($year->academicPeriods()->orderBy('starts_on')->orderBy('position')->get() as $period) {
                if ($period->starts_on !== null && $period->ends_on !== null) {
                    $options['term-'.$period->id] = (string) $period->displayName;
                }
            }
        }

        $options['custom'] = 'Custom dates';

        return $options;
    }

    private function workingHours(?StaffProfile $profile): string
    {
        $days = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
        $hours = $profile?->availabilities()->get();

        if ($hours === null || $hours->isEmpty()) {
            return 'Monday to Friday, 8:30 AM to 2:30 PM';
        }

        return $hours->map(fn (StaffAvailability $block): string => ($days[$block->day_of_week] ?? '').' '.substr((string) $block->starts_at, 0, 5).'–'.substr((string) $block->ends_at, 0, 5))->implode(', ');
    }

    /**
     * @param  array<string, string>  $options
     * @return array{key: string, label: string, type: string, required: bool, options: array<string, string>, hint: string}
     */
    private function field(string $key, string $label, string $type = 'text', bool $required = true, array $options = [], string $hint = ''): array
    {
        return compact('key', 'label', 'type', 'required', 'options', 'hint');
    }

    /**
     * @return array{type: string, text: string}
     */
    private function paragraph(string $text): array
    {
        return ['type' => 'paragraph', 'text' => $text];
    }

    /**
     * @param  array<string, string>  $rows
     * @return array{type: string, rows: array<string, string>}
     */
    private function details(array $rows): array
    {
        return ['type' => 'details', 'rows' => array_filter($rows, fn (string $value): bool => trim($value) !== '')];
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, string>>  $rows
     * @param  array<int, string>|null  $total
     * @return array{type: string, columns: array<int, string>, rows: array<int, array<int, string>>, total: array<int, string>|null}
     */
    private function table(array $columns, array $rows, ?array $total = null): array
    {
        return ['type' => 'table', 'columns' => $columns, 'rows' => $rows, 'total' => $total];
    }
}
