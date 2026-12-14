<?php

namespace App\Services\IdCard;

use App\Enums\IdCredentialStatus;
use App\Enums\IdCredentialSubjectType;
use App\Models\IdCredential;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * People with active cards but no usable profile photo for printing.
 */
class MissingIdCardPhotoFinder
{
    /**
     * @return Collection<int, array{credential: IdCredential, name: string, subject_label: string}>
     */
    public function forSchool(int $schoolId): Collection
    {
        $credentials = IdCredential::query()
            ->where('school_id', $schoolId)
            ->where('status', IdCredentialStatus::Active)
            ->orderBy('card_number')
            ->get();

        return $credentials
            ->map(function (IdCredential $credential): ?array {
                $person = $this->person($credential);

                if ($person === null || $this->hasPhoto($person['user'])) {
                    return null;
                }

                return [
                    'credential' => $credential,
                    'name' => $person['name'],
                    'subject_label' => $credential->subject_type->label(),
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @return array{name: string, user: ?User}|null
     */
    private function person(IdCredential $credential): ?array
    {
        return match ($credential->subject_type) {
            IdCredentialSubjectType::StudentRecord => $this->studentPerson((int) $credential->subject_id),
            IdCredentialSubjectType::StaffProfile => $this->staffPerson((int) $credential->subject_id),
        };
    }

    /**
     * @return array{name: string, user: ?User}|null
     */
    private function studentPerson(int $id): ?array
    {
        $record = StudentRecord::query()->with('user')->find($id);

        if ($record === null) {
            return null;
        }

        return [
            'name' => $record->user?->name ?? 'Unknown child',
            'user' => $record->user,
        ];
    }

    /**
     * @return array{name: string, user: ?User}|null
     */
    private function staffPerson(int $id): ?array
    {
        $profile = StaffProfile::query()->with('user')->find($id);

        if ($profile === null) {
            return null;
        }

        return [
            'name' => $profile->user?->name ?? 'Unknown staff',
            'user' => $profile->user,
        ];
    }

    private function hasPhoto(?User $user): bool
    {
        if ($user === null || $user->profile_photo_path === null) {
            return false;
        }

        $disk = (string) config('jetstream.profile_photo_disk', 'public');

        return Storage::disk($disk)->exists($user->profile_photo_path);
    }
}
