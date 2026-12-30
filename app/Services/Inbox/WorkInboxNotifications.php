<?php

namespace App\Services\Inbox;

use App\Enums\LeaveStatus;
use App\Enums\WorkInboxKind as Kind;
use App\Models\User;
use App\Notifications\GuardianLeaveRequestedNotification;
use App\Notifications\WorkInboxNotification;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Read the unread notifications behind the bell.
 *
 * A notification whose request is already finished is left out, even when
 * somebody else dealt with it.
 */
class WorkInboxNotifications
{
    private const SCAN = 100;

    public function __construct(private WorkInbox $inbox) {}

    /**
     * @return array<int, array{id: string, title: string, detail: string, receivedLabel: string, url: string}>
     */
    public function unreadFor(User $person): array
    {
        $schoolId = current_school_id();

        if ($schoolId === null) {
            return [];
        }

        $found = [];
        $idsByKind = [];

        $notifications = $person->unreadNotifications()
            ->whereIn('type', [WorkInboxNotification::class, GuardianLeaveRequestedNotification::class])
            ->limit(self::SCAN)
            ->get();

        foreach ($notifications as $notification) {
            $entry = $this->entryOf($notification, $schoolId);

            if ($entry === null) {
                continue;
            }

            $found[] = $entry;
            $idsByKind[$entry['kind']->value][] = $entry['request'];
        }

        $waiting = [];

        foreach ($idsByKind as $kind => $ids) {
            $waiting[$kind] = $this->inbox->stillWaiting($person, Kind::from($kind), $ids);
        }

        $unread = [];

        foreach ($found as $entry) {
            if (in_array($entry['request'], $waiting[$entry['kind']->value], true)) {
                $unread[] = [
                    'id' => $entry['id'],
                    'title' => $entry['title'],
                    'detail' => $entry['detail'],
                    'receivedLabel' => $entry['receivedLabel'],
                    'url' => $entry['url'],
                ];
            }
        }

        return $unread;
    }

    /**
     * Mark one notification read and say where it leads.
     */
    public function open(User $person, string $id): ?string
    {
        $schoolId = current_school_id();

        if ($schoolId === null) {
            return null;
        }

        $notification = $person->notifications()
            ->whereIn('type', [WorkInboxNotification::class, GuardianLeaveRequestedNotification::class])
            ->whereKey($id)
            ->first();

        if (!$notification instanceof DatabaseNotification) {
            return null;
        }

        $entry = $this->entryOf($notification, $schoolId);

        if ($entry === null) {
            return null;
        }

        $notification->markAsRead();

        return $this->inbox->stillWaiting($person, $entry['kind'], [$entry['request']]) === []
            ? route('inbox.index')
            : $entry['url'];
    }

    public function markAllRead(User $person): void
    {
        $ids = array_column($this->unreadFor($person), 'id');

        if ($ids !== []) {
            $person->unreadNotifications()->whereKey($ids)->update(['read_at' => now()]);
        }
    }

    /**
     * @return array{id: string, kind: Kind, request: int, title: string, detail: string, receivedLabel: string, url: string}|null
     */
    private function entryOf(DatabaseNotification $notification, int $schoolId): ?array
    {
        $data = (array) $notification->data;

        if ($notification->type === GuardianLeaveRequestedNotification::class) {
            $kind = Kind::GuardianLeave;
            $request = (int) ($data['leave_id'] ?? 0);
            $title = 'Absence request for '.($data['child_name'] ?? 'a learner');
            $from = (string) ($data['leave_date'] ?? '');
            $until = (string) ($data['leave_until'] ?? $from);
            $detail = $from === $until ? $from : $from.' – '.$until;
        } else {
            if ((int) ($data['school_id'] ?? 0) !== $schoolId) {
                return null;
            }

            $kind = Kind::tryFrom((string) ($data['kind'] ?? ''));

            if ($kind === null) {
                return null;
            }

            $request = (int) ($data['request_id'] ?? 0);
            $title = (string) ($data['title'] ?? '');
            $detail = (string) ($data['detail'] ?? '');
        }

        return [
            'id' => (string) $notification->id,
            'kind' => $kind,
            'request' => $request,
            'title' => $title,
            'detail' => $detail,
            'receivedLabel' => (string) school_time($notification->created_at)?->format('j M, g:i A'),
            'url' => match ($kind) {
                Kind::Document => route('document-requests.show', $request),
                Kind::GuardianLeave => route('guardian-leave.index'),
                Kind::StaffLeave => route('staff-leave.index', ['status' => LeaveStatus::Requested->value]),
                Kind::FamilyRequest => route('portal-requests.index'),
                Kind::WhatsappHandoff => route('whatsapp-handoffs.index'),
                Kind::AdmissionEnquiry => route('admissions.enquiries.index'),
            },
        ];
    }
}
