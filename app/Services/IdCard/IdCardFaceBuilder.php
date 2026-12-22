<?php

namespace App\Services\IdCard;

use App\Enums\IdCardPattern;
use App\Enums\IdCredentialSubjectType;
use App\Models\AcademicYear;
use App\Models\IdCardTemplate;
use App\Models\IdCredential;
use App\Models\ParentRecord;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

/**
 * Assemble one printable card face from a credential + template.
 */
class IdCardFaceBuilder
{
    public function __construct(
        private IdCardDesignCatalog $designs,
        private CredentialQrCode $qrCodes,
        private IdCredentialToken $tokens,
        private SchoolLogoProcessor $logos,
    ) {}

    /**
     * @param  array{token?: string}|null  $options  Pass plaintext token when available (issue/reprint with known token).
     * @return array<string, mixed>
     */
    public function build(IdCredential $credential, IdCardTemplate $template, ?array $options = null): array
    {
        if ($credential->school_id !== $template->school_id) {
            throw new InvalidArgumentException('The card template belongs to a different campus.');
        }

        $design = $this->designs->get($template->design_key);
        $colours = array_merge($design['colours'], array_filter($template->colours ?? []));
        $school = $credential->school ?? $template->school;
        $subject = $this->resolveSubject($credential);

        $token = $options['token'] ?? null;
        $publicUrl = is_string($token) && $token !== ''
            ? $this->tokens->publicUrl($token)
            : null;
        $qrDataUri = $publicUrl !== null
            ? $this->qrCodes->dataUri($publicUrl)
            : null;

        $showLogo = $template->show_logo ?? true;
        $removeLogoBackground = (bool) ($template->remove_logo_background ?? false);

        return [
            'template' => $template,
            'design_key' => $template->design_key,
            'layout' => $design['layout'],
            'motif' => $design['motif'],
            'orientation' => $template->orientation->value,
            'pattern' => ($template->pattern ?? IdCardPattern::Corners)->value,
            'colours' => $colours,
            'school_name' => $school->name,
            'school_logo_data_uri' => $showLogo ? $this->logos->dataUri($school->logo_path, $removeLogoBackground) : null,
            'remove_logo_background' => $removeLogoBackground,
            'school_address' => $this->schoolAddress($school),
            'school_phone' => $template->back_phone ?: $school->phone,
            'academic_year' => $subject['academic_year'],
            'person_name' => $subject['name'],
            'role_or_programme' => $subject['role_or_programme'],
            'admission_or_staff_number' => $subject['number'],
            'blood_group' => $subject['blood_group'],
            'mother_name' => $subject['mother_name'],
            'father_name' => $subject['father_name'],
            'guardian_phone' => $subject['guardian_phone'],
            'emergency_contact' => $subject['emergency_contact'],
            'emergency_contact_name' => $subject['emergency_contact_name'],
            'card_number' => $credential->card_number,
            'photo_data_uri' => $subject['photo_data_uri'],
            'has_photo' => $subject['photo_data_uri'] !== null,
            'qr_data_uri' => $qrDataUri,
            'public_url' => $publicUrl,
            'back_phone' => $template->back_phone ?: $school->phone,
            'back_text' => $template->back_text,
            'show_logo' => $showLogo,
            'show_blood_group' => $template->show_blood_group,
            'show_admission_number' => $template->show_admission_number,
            'show_role_or_programme' => $template->show_role_or_programme,
            'show_guardian_details' => $template->show_guardian_details ?? true,
            'show_academic_year' => $template->show_academic_year ?? true,
            'subject_label' => $credential->subject_type->label(),
            'date_of_birth' => $subject['date_of_birth'],
            'person_address' => $subject['person_address'],
            'person_email' => $subject['person_email'],
        ];
    }

    private function formatBirthday(mixed $birthday): ?string
    {
        if ($birthday === null || $birthday === '') {
            return null;
        }

        return Carbon::parse($birthday)->format('d-m-Y');
    }

    private function personAddress(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        $line = collect([
            $user->address,
            $user->city,
            $user->state,
        ])->filter()->implode(', ');

        return $line !== '' ? $line : null;
    }

    /**
     * @return array{
     *     name: string,
     *     role_or_programme: ?string,
     *     number: ?string,
     *     blood_group: ?string,
     *     photo_data_uri: ?string,
     *     mother_name: ?string,
     *     father_name: ?string,
     *     guardian_phone: ?string,
     *     emergency_contact: ?string,
     *     emergency_contact_name: ?string,
     *     academic_year: ?string,
     *     date_of_birth: ?string,
     *     person_address: ?string,
     *     person_email: ?string
     * }
     */
    private function resolveSubject(IdCredential $credential): array
    {
        return match ($credential->subject_type) {
            IdCredentialSubjectType::StudentRecord => $this->fromStudent((int) $credential->subject_id),
            IdCredentialSubjectType::StaffProfile => $this->fromStaff((int) $credential->subject_id),
            IdCredentialSubjectType::AuthorisedPickup => throw new RuntimeException('Authorised pickup cards are not printed from this template.'),
        };
    }

    /**
     * @return array{
     *     name: string,
     *     role_or_programme: ?string,
     *     number: ?string,
     *     blood_group: ?string,
     *     photo_data_uri: ?string,
     *     mother_name: ?string,
     *     father_name: ?string,
     *     guardian_phone: ?string,
     *     emergency_contact: ?string,
     *     emergency_contact_name: ?string,
     *     academic_year: ?string,
     *     date_of_birth: ?string,
     *     person_address: ?string,
     *     person_email: ?string
     * }
     */
    private function fromStudent(int $id): array
    {
        $record = StudentRecord::query()
            ->with(['user.parents.user', 'academicCycleSection.academicLevel', 'healthRecord', 'school'])
            ->find($id);

        if ($record === null) {
            throw new RuntimeException('Child enrollment for this card is missing.');
        }

        $user = $record->user;
        $section = $record->academicCycleSection;
        $health = $record->healthRecord;
        $guardians = $this->guardianDetails($user);

        return [
            'name' => $user === null ? 'Unknown child' : $user->name,
            'role_or_programme' => $section?->qualifiedName(),
            'number' => $record->admission_number,
            'blood_group' => $health?->blood_group,
            'photo_data_uri' => $this->userPhotoDataUri($user),
            'mother_name' => $guardians['mother_name'],
            'father_name' => $guardians['father_name'],
            'guardian_phone' => $guardians['phone'],
            'emergency_contact' => $health?->emergency_contact_phone ?: $guardians['phone'],
            'emergency_contact_name' => $health?->emergency_contact_name,
            'academic_year' => $this->academicYearLabel($record),
            'date_of_birth' => $this->formatBirthday($user?->birthday),
            'person_address' => $this->personAddress($user),
            'person_email' => $user?->email,
        ];
    }

    /**
     * @return array{
     *     name: string,
     *     role_or_programme: ?string,
     *     number: ?string,
     *     blood_group: ?string,
     *     photo_data_uri: ?string,
     *     mother_name: ?string,
     *     father_name: ?string,
     *     guardian_phone: ?string,
     *     emergency_contact: ?string,
     *     emergency_contact_name: ?string,
     *     academic_year: ?string,
     *     date_of_birth: ?string,
     *     person_address: ?string,
     *     person_email: ?string
     * }
     */
    private function fromStaff(int $id): array
    {
        $profile = StaffProfile::query()->with('user')->find($id);

        if ($profile === null) {
            throw new RuntimeException('Staff profile for this card is missing.');
        }

        return [
            'name' => $profile->user === null ? 'Unknown staff' : $profile->user->name,
            'role_or_programme' => $profile->job_title,
            'number' => $profile->staff_number,
            'blood_group' => null,
            'photo_data_uri' => $this->userPhotoDataUri($profile->user),
            'mother_name' => null,
            'father_name' => null,
            'guardian_phone' => $profile->user?->phone,
            'emergency_contact' => $profile->user?->phone,
            'emergency_contact_name' => null,
            'academic_year' => $this->yearLabelFromContext(),
            'date_of_birth' => $this->formatBirthday($profile->user?->birthday),
            'person_address' => $this->personAddress($profile->user),
            'person_email' => $profile->user?->email,
        ];
    }

    /**
     * @return array{mother_name: ?string, father_name: ?string, phone: ?string}
     */
    private function guardianDetails(?User $learner): array
    {
        $mother = null;
        $father = null;
        $phone = null;

        if ($learner === null) {
            return ['mother_name' => null, 'father_name' => null, 'phone' => null];
        }

        foreach ($learner->parents as $parentRecord) {
            /** @var ParentRecord $parentRecord */
            $pivot = $parentRecord->getRelationValue('pivot');
            $relationship = $pivot instanceof Pivot
                ? strtolower(trim((string) $pivot->getAttribute('relationship')))
                : '';
            $name = $parentRecord->user?->name;
            $parentPhone = $parentRecord->user?->phone;
            $isFeePayer = $pivot instanceof Pivot && (bool) $pivot->getAttribute('is_fee_payer');

            if ($relationship === 'mother' && filled($name)) {
                $mother = $name;
            }

            if ($relationship === 'father' && filled($name)) {
                $father = $name;
            }

            if ($phone === null && filled($parentPhone)) {
                $phone = $parentPhone;
            }

            if ($isFeePayer && filled($parentPhone)) {
                $phone = $parentPhone;
            }
        }

        return [
            'mother_name' => $mother,
            'father_name' => $father,
            'phone' => $phone,
        ];
    }

    private function academicYearLabel(StudentRecord $record): ?string
    {
        $year = AcademicYear::query()
            ->whereIn('id', $record->academicYears()->select('academic_years.id'))
            ->orderByDesc('starts_on')
            ->first();

        if ($year === null) {
            return $this->yearLabelFromContext();
        }

        return $this->formatYearLabel($year);
    }

    private function yearLabelFromContext(): ?string
    {
        $year = current_academic_year();

        if ($year === null) {
            return null;
        }

        return $this->formatYearLabel($year);
    }

    private function formatYearLabel(AcademicYear $year): string
    {
        $start = $year->starts_on?->format('Y') ?? (string) $year->start_year;
        $end = $year->ends_on?->format('Y') ?? (string) $year->stop_year;

        return $end !== $start ? $start.'-'.$end : $start;
    }

    private function schoolAddress(School $school): string
    {
        $parts = [];
        $address = trim((string) $school->address);

        if ($address !== '') {
            $parts[] = $address;
        }

        foreach ([$school->city, $school->state] as $part) {
            $value = trim((string) $part);

            if ($value === '') {
                continue;
            }

            $haystack = mb_strtolower(implode(', ', $parts));

            if (!str_contains($haystack, mb_strtolower($value))) {
                $parts[] = $value;
            }
        }

        $line = implode(', ', $parts);
        $postalCode = trim((string) $school->postal_code);

        if ($postalCode !== '' && !str_contains($line, $postalCode)) {
            return $line !== '' ? $line.' - '.$postalCode : $postalCode;
        }

        return $line;
    }

    private function userPhotoDataUri(?User $user): ?string
    {
        if ($user === null || $user->profile_photo_path === null) {
            return null;
        }

        return $this->fileDataUri($user->profile_photo_path, $this->profilePhotoDisk());
    }

    private function fileDataUri(?string $path, ?string $disk = null): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $disk ??= 'public';

        if (!Storage::disk($disk)->exists($path)) {
            return null;
        }

        $bytes = Storage::disk($disk)->get($path);
        $mime = Storage::disk($disk)->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    private function profilePhotoDisk(): string
    {
        return (string) config('jetstream.profile_photo_disk', 'public');
    }
}
