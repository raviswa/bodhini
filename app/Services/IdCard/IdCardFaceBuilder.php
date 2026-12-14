<?php

namespace App\Services\IdCard;

use App\Enums\IdCredentialSubjectType;
use App\Models\IdCardTemplate;
use App\Models\IdCredential;
use App\Models\StaffProfile;
use App\Models\StudentHealthRecord;
use App\Models\StudentRecord;
use App\Models\User;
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
    ) {}

    /**
     * @param  array{token?: string}|null  $options  Pass plaintext token when available (issue/reprint with known token).
     * @return array{
     *     template: IdCardTemplate,
     *     design_key: string,
     *     orientation: string,
     *     colours: array{primary: string, secondary: string, accent: string, text: string, background: string},
     *     school_name: string,
     *     school_logo_data_uri: ?string,
     *     person_name: string,
     *     role_or_programme: ?string,
     *     admission_or_staff_number: ?string,
     *     blood_group: ?string,
     *     card_number: string,
     *     photo_data_uri: ?string,
     *     has_photo: bool,
     *     qr_data_uri: ?string,
     *     public_url: ?string,
     *     back_phone: ?string,
     *     back_text: ?string,
     *     show_blood_group: bool,
     *     show_admission_number: bool,
     *     show_role_or_programme: bool,
     *     subject_label: string,
     * }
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

        return [
            'template' => $template,
            'design_key' => $template->design_key,
            'orientation' => $template->orientation->value,
            'colours' => $colours,
            'school_name' => $school->name,
            'school_logo_data_uri' => $this->fileDataUri($school->logo_path),
            'person_name' => $subject['name'],
            'role_or_programme' => $subject['role_or_programme'],
            'admission_or_staff_number' => $subject['number'],
            'blood_group' => $subject['blood_group'],
            'card_number' => $credential->card_number,
            'photo_data_uri' => $subject['photo_data_uri'],
            'has_photo' => $subject['photo_data_uri'] !== null,
            'qr_data_uri' => $qrDataUri,
            'public_url' => $publicUrl,
            'back_phone' => $template->back_phone ?: $school->phone,
            'back_text' => $template->back_text,
            'show_blood_group' => $template->show_blood_group,
            'show_admission_number' => $template->show_admission_number,
            'show_role_or_programme' => $template->show_role_or_programme,
            'subject_label' => $credential->subject_type->label(),
        ];
    }

    /**
     * @return array{name: string, role_or_programme: ?string, number: ?string, blood_group: ?string, photo_data_uri: ?string}
     */
    private function resolveSubject(IdCredential $credential): array
    {
        return match ($credential->subject_type) {
            IdCredentialSubjectType::StudentRecord => $this->fromStudent((int) $credential->subject_id),
            IdCredentialSubjectType::StaffProfile => $this->fromStaff((int) $credential->subject_id),
        };
    }

    /**
     * @return array{name: string, role_or_programme: ?string, number: ?string, blood_group: ?string, photo_data_uri: ?string}
     */
    private function fromStudent(int $id): array
    {
        $record = StudentRecord::query()
            ->with(['user', 'academicCycleSection.academicLevel'])
            ->find($id);

        if ($record === null) {
            throw new RuntimeException('Child enrollment for this card is missing.');
        }

        $user = $record->user;
        $section = $record->academicCycleSection;

        return [
            'name' => $user?->name ?? 'Unknown child',
            'role_or_programme' => $section?->qualifiedName(),
            'number' => $record->admission_number,
            'blood_group' => StudentHealthRecord::query()
                ->where('student_record_id', $record->id)
                ->value('blood_group'),
            'photo_data_uri' => $this->userPhotoDataUri($user),
        ];
    }

    /**
     * @return array{name: string, role_or_programme: ?string, number: ?string, blood_group: ?string, photo_data_uri: ?string}
     */
    private function fromStaff(int $id): array
    {
        $profile = StaffProfile::query()->with('user')->find($id);

        if ($profile === null) {
            throw new RuntimeException('Staff profile for this card is missing.');
        }

        return [
            'name' => $profile->user?->name ?? 'Unknown staff',
            'role_or_programme' => $profile->job_title,
            'number' => $profile->staff_number,
            'blood_group' => null,
            'photo_data_uri' => $this->userPhotoDataUri($profile->user),
        ];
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
