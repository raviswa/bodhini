<?php

namespace App\Actions\Inbox;

use App\Enums\AccountStatus;
use App\Enums\WorkInboxKind;
use App\Models\AdmissionEnquiry;
use App\Models\School;
use App\Models\User;
use App\Notifications\WorkInboxNotification;
use App\Services\Inbox\WorkInbox;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Tell the people who can deal with a new request that it arrived.
 */
class NotifyWorkInbox
{
    public function __construct(private WorkInbox $inbox) {}

    /**
     * Notify once the request is saved. A failure here never fails the request.
     *
     * @param  string|null  $alreadyMailed  An address that was sent another email about this request.
     */
    public function notify(Model $request, User|int|null $requester = null, ?string $alreadyMailed = null): void
    {
        $requesterId = $requester instanceof User ? (int) $requester->id : $requester;

        DB::afterCommit(function () use ($request, $requesterId, $alreadyMailed): void {
            try {
                $this->deliver($request, $requesterId, $alreadyMailed);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }

    private function deliver(Model $request, ?int $requesterId, ?string $alreadyMailed): void
    {
        $schoolId = (int) $request->getAttribute('school_id');
        $previous = school_context()->school();
        $switching = $previous?->id !== $schoolId;

        if ($switching) {
            $school = School::query()->find($schoolId);

            if ($school === null) {
                return;
            }

            school_context()->set($school, remember: false);
        } else {
            $school = $previous;
        }

        try {
            $kind = $this->inbox->kindOf($request);
            $requestId = (int) $request->getKey();
            $description = null;

            foreach ($this->candidates($request, $kind, $schoolId) as $person) {
                if ((int) $person->id === $requesterId || $this->inbox->stillWaiting($person, $kind, [$requestId]) === []) {
                    continue;
                }

                $description ??= $this->inbox->describe($request);

                try {
                    $person->notify(new WorkInboxNotification(
                        kind: $kind,
                        requestId: $requestId,
                        schoolId: $schoolId,
                        schoolName: (string) $school?->name,
                        title: $description['title'],
                        detail: $description['detail'],
                        url: $description['url'],
                        byMail: $this->shouldMail($person, $alreadyMailed),
                    ));
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        } finally {
            if ($switching) {
                school_context()->set($previous, remember: false);
            }
        }
    }

    /**
     * Active members of the school who hold one of the permissions for this kind.
     *
     * @return Collection<int, User>
     */
    private function candidates(Model $request, WorkInboxKind $kind, int $schoolId): Collection
    {
        $query = User::query()->ofSchool($schoolId)
            ->whereNotIn('account_status', [AccountStatus::Suspended, AccountStatus::Archived]);

        if ($request instanceof AdmissionEnquiry && $request->assigned_to !== null) {
            return $query->whereKey($request->assigned_to)->get();
        }

        $morph = (new User)->getMorphClass();

        $throughRoles = DB::table('model_has_roles')
            ->join('role_has_permissions', 'role_has_permissions.role_id', '=', 'model_has_roles.role_id')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('model_has_roles.school_id', $schoolId)
            ->where('model_has_roles.model_type', $morph)
            ->whereIn('permissions.name', $kind->permissions())
            ->select('model_has_roles.model_id');

        $direct = DB::table('model_has_permissions')
            ->join('permissions', 'permissions.id', '=', 'model_has_permissions.permission_id')
            ->where('model_has_permissions.school_id', $schoolId)
            ->where('model_has_permissions.model_type', $morph)
            ->whereIn('permissions.name', $kind->permissions())
            ->select('model_has_permissions.model_id');

        return $query->where(fn ($holders) => $holders->whereIn('id', $throughRoles)->orWhereIn('id', $direct))->get();
    }

    private function shouldMail(User $person, ?string $alreadyMailed): bool
    {
        $email = mb_strtolower(trim((string) $person->email));

        return $email !== ''
            && !str_ends_with($email, '.invalid')
            && $email !== mb_strtolower(trim((string) $alreadyMailed));
    }
}
