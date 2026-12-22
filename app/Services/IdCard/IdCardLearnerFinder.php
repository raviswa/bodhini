<?php

namespace App\Services\IdCard;

use App\Enums\GuardianConsentKind;
use App\Enums\IdCredentialStatus;
use App\Enums\IdCredentialSubjectType;
use App\Models\IdCredential;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Parent\GuardianLinkConsent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;

/**
 * Children the office can find when issuing or reprinting ID cards.
 */
class IdCardLearnerFinder
{
    public function __construct(private GuardianLinkConsent $guardianLinkConsent) {}

    public function forSchool(int $schoolId, string $search = '', string $photos = 'with', int $perPage = 40): Paginator
    {
        $photos = in_array($photos, ['with', 'missing', 'all'], true) ? $photos : 'with';
        $search = trim($search);
        $page = Paginator::resolveCurrentPage();

        $records = StudentRecord::query()
            ->inSchool($schoolId)
            ->enrolled()
            ->with('user')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $match) use ($search): void {
                    $match->where('admission_number', 'like', '%'.$search.'%')
                        ->orWhereHas('user', function (Builder $user) use ($search): void {
                            $user->where('name', 'like', '%'.$search.'%');
                        });
                });
            })
            ->orderBy('admission_number')
            ->orderBy('id')
            ->get();

        $credentials = IdCredential::query()
            ->where('school_id', $schoolId)
            ->where('status', IdCredentialStatus::Active)
            ->where('subject_type', IdCredentialSubjectType::StudentRecord)
            ->whereIn('subject_id', $records->pluck('id'))
            ->get()
            ->keyBy('subject_id');

        $rows = [];

        foreach ($records as $record) {
            $user = $record->user;

            if (!$user instanceof User) {
                continue;
            }

            $hasPhoto = $user->hasProfilePhotoFile();

            if ($photos === 'with' && !$hasPhoto) {
                continue;
            }

            if ($photos === 'missing' && $hasPhoto) {
                continue;
            }

            $credential = $credentials->get($record->id);

            $rows[] = [
                'student_record_id' => $record->id,
                'user_id' => $user->id,
                'name' => (string) $user->name,
                'admission_number' => $record->admission_number,
                'has_photo' => $hasPhoto,
                'photo_consent' => $this->guardianLinkConsent->has($user, GuardianConsentKind::PhotoOnId),
                'credential' => $credential instanceof IdCredential ? $credential : null,
                'show_url' => route('students.show', $user),
            ];
        }

        $pageRows = array_slice($rows, ($page - 1) * $perPage, $perPage);

        return new Paginator(
            $pageRows,
            count($rows),
            $perPage,
            $page,
            [
                'path' => Paginator::resolveCurrentPath(),
                'query' => request()->query(),
            ],
        );
    }

    /**
     * @param  Collection<int, IdCredential>  $credentials
     * @return Collection<int, array{credential: IdCredential, name: string}>
     */
    public function namedCredentials(Collection $credentials): Collection
    {
        return $credentials->map(function (IdCredential $credential): array {
            return [
                'credential' => $credential,
                'name' => $this->credentialName($credential),
            ];
        });
    }

    private function credentialName(IdCredential $credential): string
    {
        return match ($credential->subject_type) {
            IdCredentialSubjectType::StudentRecord => $this->studentName((int) $credential->subject_id),
            IdCredentialSubjectType::StaffProfile => $this->staffName((int) $credential->subject_id),
            default => $credential->card_number,
        };
    }

    private function studentName(int $studentRecordId): string
    {
        $record = StudentRecord::query()->with('user')->find($studentRecordId);
        $user = $record?->user;

        return $user instanceof User ? (string) $user->name : 'Unknown child';
    }

    private function staffName(int $staffProfileId): string
    {
        $profile = StaffProfile::query()->with('user')->find($staffProfileId);
        $user = $profile?->user;

        return $user instanceof User ? (string) $user->name : 'Unknown staff';
    }
}
