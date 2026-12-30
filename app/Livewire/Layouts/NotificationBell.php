<?php

namespace App\Livewire\Layouts;

use App\Services\Inbox\WorkInbox;
use App\Services\Inbox\WorkInboxNotifications;
use Illuminate\View\View;
use Livewire\Component;

/**
 * The bell in the header that lists new requests for the signed-in person.
 */
class NotificationBell extends Component
{
    public function openNotification(string $id, WorkInboxNotifications $notifications): void
    {
        $url = $notifications->open(auth()->user(), $id);

        if ($url !== null) {
            $this->redirect($url, navigate: false);
        }
    }

    public function markAllRead(WorkInboxNotifications $notifications): void
    {
        $notifications->markAllRead(auth()->user());
    }

    public function render(WorkInbox $inbox, WorkInboxNotifications $notifications): View
    {
        $person = auth()->user();
        $visible = $inbox->mayOpen($person);
        $unread = $visible ? $notifications->unreadFor($person) : [];

        return view('livewire.layouts.notification-bell', [
            'visible' => $visible,
            'unreadCount' => count($unread),
            'unread' => array_slice($unread, 0, 10),
        ]);
    }
}
