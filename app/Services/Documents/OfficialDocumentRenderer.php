<?php

namespace App\Services\Documents;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\OfficialDocumentTemplate;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\User;
use App\Notifications\OfficialDocumentNotification;
use App\Services\Print\PrintService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Lay out, render, and send the certificates and letters a school issues.
 */
class OfficialDocumentRenderer
{
    /**
     * The titles a document may put before a name.
     *
     * @var array<int, string>
     */
    public const array TITLES = ['Mr.', 'Ms.', 'Mrs.'];

    public function __construct(private RecordAuditEvent $auditor) {}

    /**
     * @return array{schoolName: string, schoolPlace: string, schoolAddress: string, schoolContact: string, schoolLogo: string|null}
     */
    public function letterhead(School $school, bool $embedLogo = true): array
    {
        $city = trim((string) $school->city);
        $contact = array_filter([
            filled($school->phone) ? 'Phone: '.$school->phone : null,
            filled($school->email) ? 'Email: '.$school->email : null,
        ]);

        return [
            'schoolName' => $school->name,
            'schoolPlace' => $city === '' ? $school->name : $school->name.', '.$city,
            'schoolAddress' => $this->addressOf($school),
            'schoolContact' => implode(' | ', $contact),
            'schoolLogo' => $this->logoOf($school, $embedLogo),
        ];
    }

    public function reference(School $school, OfficialDocumentTemplate $template, string $number, Carbon $issuedOn): string
    {
        return $this->schoolInitials($school).'/'.$template->code().'/'.$issuedOn->format('Y').'/'.$number;
    }

    public function titleFor(User $person): string
    {
        return match (mb_strtolower(trim((string) $person->gender))) {
            'male' => 'Mr.',
            'female' => 'Ms.',
            default => '',
        };
    }

    public function signatoryDesignationOf(User $actor): string
    {
        $jobTitle = trim((string) StaffProfile::query()->inSchool()->where('user_id', $actor->id)->value('job_title'));

        return $jobTitle === '' ? 'Principal' : $jobTitle;
    }

    public function formatDate(?string $date): string
    {
        if (!$this->isDate($date)) {
            return '—';
        }

        [$year, $month, $day] = explode('-', (string) $date);

        return $day.'/'.$month.'/'.$year;
    }

    public function isDate(?string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    public function money(?string $amount, int $times = 1): string
    {
        if (!is_numeric($amount)) {
            return '—';
        }

        return money_text(round((float) $amount * $times, 2));
    }

    /**
     * @param  array<string, mixed>  $document
     */
    public function pdf(array $document): string
    {
        return PrintService::render(
            'print.official-document',
            ['document' => $document],
            ['paper' => 'a4', 'orientation' => 'portrait', 'title' => (string) ($document['heading'] ?? 'Document')],
        );
    }

    public function fileName(OfficialDocumentTemplate $template, User $person): string
    {
        $name = Str::slug((string) $person->name);
        $kind = Str::title(str_replace('-', ' ', $template->value));

        return str_replace(' ', '-', $kind).'-'.($name === '' ? $person->id : $name).'.pdf';
    }

    public function emailSubject(School $school, OfficialDocumentTemplate $template, User $person): string
    {
        return $template->label().' for '.$person->name.' – '.$school->name;
    }

    public function emailMessage(School $school, OfficialDocumentTemplate $template, User $person): string
    {
        $about = $template->isForStaff()
            ? 'Please find attached your '.$template->label().' issued by '.$school->name.'.'
            : 'Please find attached the '.$template->label().' for '.$person->name.' issued by '.$school->name.'.';

        $contact = array_filter([
            filled($school->phone) ? (string) $school->phone : null,
            filled($school->email) ? (string) $school->email : null,
        ]);

        return $about."\n\n"
            .'If you have any questions, please contact the school office'
            .($contact === [] ? '.' : ' at '.implode(' or ', $contact).'.')
            ."\n\nThank you.";
    }

    /**
     * @param  array<string, string|bool>  $marks  the signature and seal applied
     */
    public function recordDownload(OfficialDocumentTemplate $template, User $person, string $reference, array $marks = []): void
    {
        $this->auditor->record(AuditAction::OfficialDocumentIssued, $person, [
            'template' => $template->value,
            'reference' => $reference,
            'delivery' => 'download',
            ...$marks,
        ], school: current_school_id());
    }

    /**
     * @param  array<string, string|bool>  $marks  the signature and seal applied
     */
    public function email(
        School $school,
        OfficialDocumentTemplate $template,
        User $person,
        string $reference,
        string $address,
        string $recipientName,
        string $subject,
        string $message,
        string $pdf,
        array $marks = [],
    ): void {
        Notification::route('mail', $address)->notify(new OfficialDocumentNotification(
            schoolName: $school->name,
            replyTo: filled($school->email) ? (string) $school->email : null,
            recipientName: $recipientName,
            subject: $subject,
            message: $message,
            fileName: $this->fileName($template, $person),
            encodedPdf: base64_encode($pdf),
        ));

        $this->auditor->record(AuditAction::OfficialDocumentIssued, $person, [
            'template' => $template->value,
            'reference' => $reference,
            'delivery' => 'email',
            'recipient' => $address,
            ...$marks,
        ], school: $school);
    }

    private function schoolInitials(School $school): string
    {
        $initials = trim((string) $school->initials);

        if ($initials !== '') {
            return $initials;
        }

        $words = preg_split('/\s+/', trim($school->name)) ?: [];
        $derived = implode('', array_map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)), $words));

        return $derived === '' ? 'SCH' : mb_substr($derived, 0, 6);
    }

    private function addressOf(School $school): string
    {
        $street = trim((string) $school->address);
        $city = trim((string) $school->city);
        $postalCode = trim((string) $school->postal_code);

        $place = implode(' – ', array_filter([$city, $postalCode], fn (string $part): bool => $part !== ''));

        return implode(', ', array_filter([$street, $place], fn (string $part): bool => $part !== ''));
    }

    private function logoOf(School $school, bool $embed): ?string
    {
        $path = $school->logo_path;

        if (!is_string($path) || $path === '' || !Storage::disk('public')->exists($path)) {
            return null;
        }

        if (!$embed) {
            return Storage::disk('public')->url($path);
        }

        $bytes = (string) Storage::disk('public')->get($path);
        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}
